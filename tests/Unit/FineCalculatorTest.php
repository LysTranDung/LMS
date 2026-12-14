<?php

namespace Tests\Unit;

use App\Services\FineCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FineCalculatorTest extends TestCase
{
    #[DataProvider('lateReturnCases')]
    public function test_charges_for_each_started_day_after_the_due_date(int $minutesLate, float $expectedLateFee): void
    {
        $calculator = new FineCalculator;
        $dueDate = CarbonImmutable::parse('2026-01-01 12:00:00');
        $returnedAt = $dueDate->addMinutes($minutesLate);

        $fine = $calculator->calculate($dueDate, $returnedAt, 100000, 5000, 0);

        self::assertSame($expectedLateFee, $fine);
    }

    public static function lateReturnCases(): array
    {
        return [
            'returned early' => [-1, 0.0],
            'returned exactly on time' => [0, 0.0],
            'one minute late' => [1, 5000.0],
            'exactly one day late' => [1440, 5000.0],
            'one day and one minute late' => [1441, 10000.0],
        ];
    }

    public function test_applies_damage_rate_to_the_book_base_price(): void
    {
        $calculator = new FineCalculator;
        $dueDate = CarbonImmutable::parse('2026-01-01 12:00:00');

        $fine = $calculator->calculate($dueDate, $dueDate, 100000, 5000, 0.2);

        self::assertSame(20000.0, $fine);
    }

    public function test_adds_late_fee_and_damage_compensation(): void
    {
        $calculator = new FineCalculator;
        $dueDate = CarbonImmutable::parse('2026-01-01 12:00:00');

        $fine = $calculator->calculate(
            $dueDate,
            $dueDate->addHours(25),
            100000,
            5000,
            0.2
        );

        self::assertSame(30000.0, $fine);
    }
}
