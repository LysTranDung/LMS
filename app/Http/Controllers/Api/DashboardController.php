<?php

namespace App\Http\Controllers\Api;

use Carbon\Carbon;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowRecord;
use App\Models\User;

class DashboardController extends Controller
{
    public function stats()
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'total_books' => Book::count(),
                'total_copies' => BookCopy::count(),
                'active_loans' => BorrowRecord::where('status', 'borrowing')->count(),
                'total_users' => User::where('role', 'reader')->count(),
                'total_unpaid_fines' => User::sum('unpaid_fine'),
            ]
        ], 200);
    }
    public function overdueList()
    {
    $overdueRecords = BorrowRecord::with(['reader', 'details.bookCopy.book'])
        ->where('status', 'borrowing')
        ->where('due_date', '<', Carbon::now())
        ->get();

    return response()->json(['status' => 'success', 'data' => $overdueRecords]);
    }
}