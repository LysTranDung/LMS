<?php

namespace App\Services;

use App\Models\BorrowDetail;
use App\Models\FinePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinePaymentService
{
    public function __construct(private readonly FinePaymentAllocationPlanner $allocationPlanner) {}

    public function reconcileOutstandingBalance(int $userId): User
    {
        return DB::transaction(function () use ($userId) {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $debtCents = $this->toCents($user->unpaid_fine);
            $itemizedOutstandingCents = $this->getItemizedOutstandingCents($user->id);

            if ($debtCents === 0 && $itemizedOutstandingCents > 0) {
                $user->update([
                    'unpaid_fine' => $this->fromCents($itemizedOutstandingCents),
                ]);
            }

            return $user->fresh();
        });
    }

    public function settle(int $userId, int $paidById, $requestedAmount = null): array
    {
        if (! Schema::hasTable('fine_payments') || ! Schema::hasTable('fine_payment_allocations')) {
            abort(503, 'Fine payment history and itemized allocations are unavailable until the database migrations are applied.');
        }

        return DB::transaction(function () use ($userId, $paidById, $requestedAmount) {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $debtCents = $this->toCents($user->unpaid_fine);
            $itemizedOutstandingCents = $this->getItemizedOutstandingCents($user->id);

            // Đồng bộ dữ liệu cũ: nếu chi tiết phạt còn nợ nhưng tổng nợ tổng
            // bị ghi 0 do dữ liệu trước đây thiếu increment, khôi phục đúng nợ.
            if ($debtCents === 0 && $itemizedOutstandingCents > 0) {
                $debtCents = $itemizedOutstandingCents;
                $user->update([
                    'unpaid_fine' => $this->fromCents($debtCents),
                ]);
            }

            if ($debtCents <= 0) {
                abort(409, 'Độc giả này hiện không có nợ phạt.');
            }

            $amountCents = $requestedAmount === null
                ? $debtCents
                : $this->toCents($requestedAmount);

            if ($amountCents <= 0) {
                abort(422, 'Số tiền thu phải lớn hơn 0.');
            }

            if ($amountCents > $debtCents) {
                abort(422, 'Số tiền thu không được lớn hơn nợ phạt hiện tại.');
            }

            $details = BorrowDetail::query()
                ->where('fine_amount', '>', 0)
                ->whereHas('borrowRecord', fn ($query) => $query->where('user_id', $user->id))
                ->withSum('finePaymentAllocations as allocated_fine_amount', 'amount')
                ->orderBy('actual_return_date')
                ->orderBy('id')
                ->get();

            $outstandingDetails = [];
            $itemizedBalanceCents = 0;
            foreach ($details as $detail) {
                $remainingCents = max(
                    0,
                    $this->toCents($detail->fine_amount) - $this->toCents($detail->allocated_fine_amount ?? 0)
                );

                if ($remainingCents > 0) {
                    $outstandingDetails[] = [$detail, $remainingCents];
                    $itemizedBalanceCents += $remainingCents;
                }
            }

            if ($itemizedBalanceCents > $debtCents) {
                abort(409, 'Chi tiết tiền phạt đang lớn hơn số nợ tổng. Vui lòng đối soát trước khi thu.');
            }

            $payment = FinePayment::create([
                'user_id' => $user->id,
                'paid_by' => $paidById,
                'amount' => $this->fromCents($amountCents),
                'balance_after_payment' => $this->fromCents($debtCents - $amountCents),
                'paid_at' => now(),
            ]);

            $allocationPlan = $this->allocationPlanner->allocate(
                $amountCents,
                array_column($outstandingDetails, 1)
            );
            foreach ($allocationPlan['allocations'] as $index => $allocatedCents) {
                [$detail] = $outstandingDetails[$index];
                $payment->allocations()->create([
                    'borrow_detail_id' => $detail->id,
                    'amount' => $this->fromCents($allocatedCents),
                ]);
            }

            $unallocatedCents = $allocationPlan['unallocated_cents'];
            if ($unallocatedCents > 0) {
                $payment->allocations()->create([
                    'description' => 'Khoản phạt chưa gắn với chi tiết phiếu mượn',
                    'amount' => $this->fromCents($unallocatedCents),
                ]);
            }

            $user->update([
                'unpaid_fine' => $this->fromCents($debtCents - $amountCents),
            ]);

            return [
                $user->fresh(),
                $payment->load(['paidBy', 'allocations.borrowDetail.bookCopy.book']),
            ];
        });
    }

    private function getItemizedOutstandingCents(int $userId): int
    {
        $details = BorrowDetail::query()
            ->where('fine_amount', '>', 0)
            ->whereHas('borrowRecord', fn ($query) => $query->where('user_id', $userId))
            ->withSum('finePaymentAllocations as allocated_fine_amount', 'amount')
            ->get();

        $totalCents = 0;
        foreach ($details as $detail) {
            $totalCents += max(
                0,
                $this->toCents($detail->fine_amount) - $this->toCents($detail->allocated_fine_amount ?? 0)
            );
        }

        return $totalCents;
    }

    private function toCents($amount): int
    {
        $parts = explode('.', number_format((float) $amount, 2, '.', ''));

        return ((int) $parts[0] * 100) + (int) ($parts[1] ?? 0);
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
