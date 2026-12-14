<?php

namespace App\Services;

class FinePaymentAllocationPlanner
{
    /**
     * @param  list<int>  $outstandingAmountsCents
     * @return array{allocations: array<int, int>, unallocated_cents: int}
     */
    public function allocate(int $amountCents, array $outstandingAmountsCents): array
    {
        $allocations = [];
        $unallocatedCents = $amountCents;

        foreach ($outstandingAmountsCents as $index => $outstandingCents) {
            if ($unallocatedCents <= 0) {
                break;
            }

            $allocatedCents = min(max(0, $outstandingCents), $unallocatedCents);
            if ($allocatedCents > 0) {
                $allocations[$index] = $allocatedCents;
                $unallocatedCents -= $allocatedCents;
            }
        }

        return [
            'allocations' => $allocations,
            'unallocated_cents' => $unallocatedCents,
        ];
    }
}
