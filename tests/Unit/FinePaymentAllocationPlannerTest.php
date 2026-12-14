<?php

namespace Tests\Unit;

use App\Services\FinePaymentAllocationPlanner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FinePaymentAllocationPlannerTest extends TestCase
{
    #[DataProvider('allocationCases')]
    public function test_allocates_payment_in_order_and_preserves_unitemized_balance(
        int $amountCents,
        array $outstandingAmountsCents,
        array $expectedAllocations,
        int $expectedUnallocatedCents
    ): void {
        $planner = new FinePaymentAllocationPlanner;

        $plan = $planner->allocate($amountCents, $outstandingAmountsCents);

        self::assertSame($expectedAllocations, $plan['allocations']);
        self::assertSame($expectedUnallocatedCents, $plan['unallocated_cents']);
    }

    public static function allocationCases(): array
    {
        return [
            'partial payment of first item' => [3000, [5000, 7000], [0 => 3000], 0],
            'payment spans multiple items in order' => [10000, [8000, 4000], [0 => 8000, 1 => 2000], 0],
            'exact payment of all itemized debt' => [4000, [1500, 2500], [0 => 1500, 1 => 2500], 0],
            'unitemized remainder stays visible' => [9000, [7000], [0 => 7000], 2000],
            'no itemized debt is fully unallocated' => [5000, [], [], 5000],
            'zero-balance item is skipped' => [200, [0, 400], [1 => 200], 0],
        ];
    }
}
