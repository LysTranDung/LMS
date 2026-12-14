<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Bookshelf;
use App\Models\BorrowDetail;
use App\Models\BorrowRecord;
use App\Models\Category;
use App\Models\FinePayment;
use App\Models\User;
use App\Services\FinePaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class WebPageController extends Controller
{
    public function booksIndex(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($books) use ($search) {
                $books->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%");
            });
        }

        $books = $query->paginate(12);
        $categories = Category::all();

        return view('books.index', compact('books', 'categories'));
    }

    public function bookShow($id)
    {
        $book = Book::with('category')->findOrFail($id);

        return view('books.show', compact('book'));
    }

    public function categoriesIndex()
    {
        $categories = Category::withCount('books')->paginate(15);

        return view('categories.index', compact('categories'));
    }

    public function bookshelvesIndex()
    {
        $items = Bookshelf::with('book.category')->where('user_id', auth()->id())->get();

        return view('bookshelves.index', compact('items'));
    }

    public function myLoans()
    {
        $records = BorrowRecord::with('details.bookCopy.book')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(15);

        return view('borrows.my_loans', compact('records'));
    }

    public function borrowShow($id)
    {
        $record = BorrowRecord::with([
            'reader',
            'librarian',
            'details.bookCopy.book',
            'details.finePaymentAllocations.finePayment',
        ])->findOrFail($id);

        return view('borrows.show', compact('record'));
    }

    public function finePaymentShow($userId, $paymentId)
    {
        $payment = FinePayment::with([
            'user',
            'paidBy',
            'allocations.borrowDetail.borrowRecord',
            'allocations.borrowDetail.bookCopy.book',
        ])
            ->where('user_id', $userId)
            ->findOrFail($paymentId);

        return view('users.fine_payment_show', compact('payment'));
    }

    public function createBook()
    {
        return view('books.create', ['categories' => Category::all()]);
    }

    public function editBook($id)
    {
        return view('books.edit', [
            'book' => Book::findOrFail($id),
            'categories' => Category::all(),
        ]);
    }

    public function usersIndex(Request $request)
    {
        $query = User::query();
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($users) use ($search) {
                $users->where('full_name', 'like', "%{$search}%")
                    ->orWhere('student_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15);

        return view('users.index', compact('users'));
    }

    public function createUser()
    {
        return view('users.create');
    }

    public function userShow($id, FinePaymentService $finePaymentService)
    {
        $finePaymentService->reconcileOutstandingBalance((int) $id);
        $user = User::with([
            'borrowRecords' => fn ($query) => $query->latest('borrow_date')->limit(10),
            'borrowRecords.details.bookCopy.book',
            'borrowRecords.details.finePaymentAllocations',
        ])->findOrFail($id);
        $finePaymentsAvailable = Schema::hasTable('fine_payments');
        $finePayments = $finePaymentsAvailable
            ? $user->finePayments()->with('paidBy')->latest('paid_at')->paginate(10, ['*'], 'payments_page')
            : collect();

        return view('users.show', compact('user', 'finePayments', 'finePaymentsAvailable'));
    }

    public function dashboardStats()
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $monthStart = $now->copy()->startOfMonth();

        $stats = [
            'total_books' => Book::count(),
            'total_copies' => BookCopy::count(),
            'available_copies' => BookCopy::where('status', 'available')->count(),
            'borrowed_copies' => BookCopy::where('status', 'borrowed')->count(),
            'maintenance_copies' => BookCopy::where('status', 'maintenance')->count(),
            'lost_copies' => BookCopy::where('status', 'lost')->count(),
            'total_readers' => User::where('role', 'reader')->count(),
            'active_loans' => BorrowRecord::whereIn('status', ['borrowing', 'overdue'])->count(),
            'overdue_loans' => BorrowRecord::whereIn('status', ['borrowing', 'overdue'])
                ->where('due_date', '<', $now)
                ->count(),
            'total_unpaid_fines' => User::sum('unpaid_fine'),
            'total_fine_collected' => Schema::hasTable('fine_payments')
                ? FinePayment::sum('amount')
                : 0,
            'fines_collected_today' => Schema::hasTable('fine_payments')
                ? FinePayment::where('paid_at', '>=', $todayStart)->sum('amount')
                : 0,
            'loans_today' => BorrowRecord::where('borrow_date', '>=', $todayStart)->count(),
            'returns_today' => BorrowDetail::where('actual_return_date', '>=', $todayStart)->count(),
            'loans_this_month' => BorrowRecord::where('borrow_date', '>=', $monthStart)->count(),
        ];

        $overdueRecords = BorrowRecord::with(['reader', 'details.bookCopy.book'])
            ->whereIn('status', ['borrowing', 'overdue'])
            ->where('due_date', '<', $now)
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        $recentPayments = Schema::hasTable('fine_payments')
            ? FinePayment::with(['user', 'paidBy'])->latest('paid_at')->limit(10)->get()
            : collect();

        return view('dashboard.index', compact('stats', 'overdueRecords', 'recentPayments'));
    }
}
