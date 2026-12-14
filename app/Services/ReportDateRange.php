<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportDateRange
{
    /**
     * @return array{from: Carbon, to: Carbon}
     */
    public function resolve(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $today = Carbon::today();
        $from = Carbon::parse($validated['from'] ?? $today->copy()->startOfMonth())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? $today)->endOfDay();

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages([
                'to' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
            ]);
        }

        return compact('from', 'to');
    }
}
