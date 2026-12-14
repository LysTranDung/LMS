<?php

namespace App\Services;

use Carbon\CarbonInterface;

class FineCalculator
{
    public function calculate(
        CarbonInterface $dueDate,
        CarbonInterface $returnedAt,
        float $basePrice,
        float $lateFeePerDay,
        float $damageRate
    ): float {
        $fine = 0;

        if ($returnedAt->gt($dueDate)) {
            $daysLate = (int) ceil($dueDate->diffInHours($returnedAt) / 24);
            $fine += $daysLate * $lateFeePerDay;
        }

        return $fine + ($basePrice * $damageRate);
    }
}
