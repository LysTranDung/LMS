<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fine_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fine_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('borrow_detail_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description')->nullable();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
            $table->index('borrow_detail_id');
        });

        $userIds = DB::table('borrow_records')->select('user_id')
            ->union(DB::table('fine_payments')->select('user_id'))
            ->distinct()
            ->pluck('user_id');

        foreach ($userIds as $userId) {
            $events = [];

            $details = DB::table('borrow_details')
                ->join('borrow_records', 'borrow_records.id', '=', 'borrow_details.borrow_record_id')
                ->where('borrow_records.user_id', $userId)
                ->where('borrow_details.fine_amount', '>', 0)
                ->get([
                    'borrow_details.id',
                    'borrow_details.fine_amount',
                    'borrow_details.actual_return_date',
                    'borrow_details.created_at',
                ]);

            foreach ($details as $detail) {
                $events[] = [
                    'type' => 0,
                    'at' => $detail->actual_return_date ?: $detail->created_at ?: '',
                    'detail_id' => $detail->id,
                    'amount' => $this->toCents($detail->fine_amount),
                ];
            }

            $payments = DB::table('fine_payments')
                ->where('user_id', $userId)
                ->orderBy('paid_at')
                ->orderBy('id')
                ->get(['id', 'amount', 'paid_at', 'created_at']);

            foreach ($payments as $payment) {
                $events[] = [
                    'type' => 1,
                    'at' => $payment->paid_at ?: $payment->created_at ?: '',
                    'payment_id' => $payment->id,
                    'amount' => $this->toCents($payment->amount),
                ];
            }

            usort($events, static function (array $left, array $right): int {
                $dateOrder = strcmp($left['at'], $right['at']);

                return $dateOrder !== 0 ? $dateOrder : ($left['type'] <=> $right['type']);
            });

            $openFines = [];
            foreach ($events as $event) {
                if ($event['type'] === 0) {
                    $openFines[] = [
                        'detail_id' => $event['detail_id'],
                        'remaining' => $event['amount'],
                    ];

                    continue;
                }

                $paymentRemainder = $event['amount'];
                foreach ($openFines as &$fine) {
                    if ($paymentRemainder <= 0) {
                        break;
                    }

                    $allocated = min($fine['remaining'], $paymentRemainder);
                    if ($allocated <= 0) {
                        continue;
                    }

                    DB::table('fine_payment_allocations')->insert([
                        'fine_payment_id' => $event['payment_id'],
                        'borrow_detail_id' => $fine['detail_id'],
                        'description' => null,
                        'amount' => $this->fromCents($allocated),
                        'created_at' => $event['at'] ?: now(),
                        'updated_at' => $event['at'] ?: now(),
                    ]);

                    $fine['remaining'] -= $allocated;
                    $paymentRemainder -= $allocated;
                }
                unset($fine);

                if ($paymentRemainder > 0) {
                    DB::table('fine_payment_allocations')->insert([
                        'fine_payment_id' => $event['payment_id'],
                        'borrow_detail_id' => null,
                        'description' => 'Khoản phạt chưa gắn với chi tiết phiếu mượn',
                        'amount' => $this->fromCents($paymentRemainder),
                        'created_at' => $event['at'] ?: now(),
                        'updated_at' => $event['at'] ?: now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fine_payment_allocations');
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
};
