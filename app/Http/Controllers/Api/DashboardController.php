<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowDetail;
use App\Models\BorrowRecord;
use App\Models\FinePayment;
use App\Models\User;
use App\Services\ReportDateRange;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function stats(Request $request, ReportDateRange $dateRange)
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        ['from' => $from, 'to' => $to] = $dateRange->resolve($request);
        $finePaymentsAvailable = Schema::hasTable('fine_payments');

        return response()->json([
            'status' => 'success',
            'data' => [
                'period' => [
                    'from' => $from->toDateString(),
                    'to' => $to->toDateString(),
                ],
                'total_books' => Book::count(),
                'total_copies' => BookCopy::count(),
                'active_loans' => BorrowRecord::whereIn('status', ['borrowing', 'overdue'])->count(),
                'overdue_loans' => BorrowRecord::whereIn('status', ['borrowing', 'overdue'])->where('due_date', '<', $now)->count(),
                'total_readers' => User::where('role', 'reader')->count(),
                'total_unpaid_fines' => User::sum('unpaid_fine'),
                'available_copies' => BookCopy::where('status', 'available')->count(),
                'borrowed_copies' => BookCopy::where('status', 'borrowed')->count(),
                'maintenance_copies' => BookCopy::where('status', 'maintenance')->count(),
                'lost_copies' => BookCopy::where('status', 'lost')->count(),
                'loans_today' => BorrowRecord::where('borrow_date', '>=', $todayStart)->count(),
                'returns_today' => BorrowDetail::where('actual_return_date', '>=', $todayStart)->count(),
                'fines_collected_today' => $finePaymentsAvailable
                    ? FinePayment::where('paid_at', '>=', $todayStart)->sum('amount')
                    : 0,
                'loans_this_month' => BorrowRecord::where('borrow_date', '>=', $now->copy()->startOfMonth())->count(),
                'loans_in_period' => BorrowRecord::whereBetween('borrow_date', [$from, $to])->count(),
                'returns_in_period' => BorrowDetail::whereBetween('actual_return_date', [$from, $to])->count(),
                'readers_created_in_period' => User::where('role', 'reader')
                    ->whereBetween('created_at', [$from, $to])
                    ->count(),
                'fines_collected_in_period' => $finePaymentsAvailable
                    ? FinePayment::whereBetween('paid_at', [$from, $to])->sum('amount')
                    : 0,
                'total_fine_collected' => $finePaymentsAvailable ? FinePayment::sum('amount') : 0,
            ],
        ], 200);
    }

    public function overdueList()
    {
        $overdueRecords = BorrowRecord::with(['reader', 'details.bookCopy.book'])
            ->whereIn('status', ['borrowing', 'overdue'])
            ->where('due_date', '<', Carbon::now())
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString();

        return response()->json(['status' => 'success', 'data' => $overdueRecords]);
    }
}
