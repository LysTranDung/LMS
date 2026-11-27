<?php

namespace App\Services;

use App\Models\FinePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinePaymentService
{
    public function settle(int $userId, int $paidById): array
    {
        if (!Schema::hasTable('fine_payments')) {
            abort(503, 'Fine payment history is not available until the database migration is applied.');
        }

        return DB::transaction(function () use ($userId, $paidById) {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            $amount = $user->unpaid_fine;

            if ((float) $amount <= 0) {
                abort(409, 'Độc giả này hiện không có nợ phạt.');
            }

            $payment = FinePayment::create([
                'user_id' => $user->id,
                'paid_by' => $paidById,
                'amount' => $amount,
                'paid_at' => now(),
            ]);

            $user->update(['unpaid_fine' => 0]);

            return [$user->fresh(), $payment];
        });
    }
}
