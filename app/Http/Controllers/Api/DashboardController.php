<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowRecord;
use App\Models\FinePayment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function stats()
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_books' => Book::count(),
                'total_copies' => BookCopy::count(),
                'active_loans' => BorrowRecord::whereIn('status', ['borrowing', 'overdue'])->count(),
                'overdue_loans' => BorrowRecord::whereIn('status', ['borrowing', 'overdue'])->where('due_date', '<', $now)->count(),
                'total_users' => User::where('role', 'reader')->count(),
                'total_unpaid_fines' => User::sum('unpaid_fine'),
                'available_copies' => BookCopy::where('status', 'available')->count(),
                'borrowed_copies' => BookCopy::where('status', 'borrowed')->count(),
                'maintenance_copies' => BookCopy::where('status', 'maintenance')->count(),
                'lost_copies' => BookCopy::where('status', 'lost')->count(),
                'loans_today' => BorrowRecord::where('borrow_date', '>=', $todayStart)->count(),
                'total_fine_collected' => Schema::hasTable('fine_payments') ? FinePayment::sum('amount') : 0,
            ],
        ], 200);
    }

    public function overdueList()
    {
        $overdueRecords = BorrowRecord::with(['reader', 'details.bookCopy.book'])
            ->whereIn('status', ['borrowing', 'overdue'])
            ->where('due_date', '<', Carbon::now())
            ->get();

        return response()->json(['status' => 'success', 'data' => $overdueRecords]);
    }
}
