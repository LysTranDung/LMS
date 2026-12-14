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
use App\Services\ReportDateRange;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function dashboardStats(Request $request, ReportDateRange $dateRange)
    {
        $now = Carbon::now();
        ['from' => $from, 'to' => $to] = $dateRange->resolve($request);
        $finePaymentsAvailable = Schema::hasTable('fine_payments');
        $stats = $this->dashboardStatistics($from, $to);

        $overdueRecords = BorrowRecord::with(['reader', 'details.bookCopy.book'])
            ->whereIn('status', ['borrowing', 'overdue'])
            ->where('due_date', '<', $now)
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        $recentPayments = $finePaymentsAvailable
            ? FinePayment::with(['user', 'paidBy'])
                ->whereBetween('paid_at', [$from, $to])
                ->latest('paid_at')
                ->limit(10)
                ->get()
            : collect();

        $period = [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ];

        return view('dashboard.index', compact('stats', 'overdueRecords', 'recentPayments', 'period'));
    }

    public function exportDashboardStats(Request $request, ReportDateRange $dateRange): StreamedResponse
    {
        ['from' => $from, 'to' => $to] = $dateRange->resolve($request);
        $stats = $this->dashboardStatistics($from, $to);
        $labels = [
            'total_books' => 'Tổng đầu sách',
            'total_copies' => 'Tổng bản sách',
            'available_copies' => 'Bản sách sẵn có',
            'borrowed_copies' => 'Bản sách đang mượn',
            'maintenance_copies' => 'Bản sách bảo trì',
            'lost_copies' => 'Bản sách bị mất',
            'total_readers' => 'Tổng độc giả',
            'active_loans' => 'Phiếu đang mượn',
            'overdue_loans' => 'Phiếu quá hạn hiện tại',
            'total_unpaid_fines' => 'Tổng nợ phạt hiện tại',
            'total_fine_collected' => 'Tổng tiền phạt đã thu',
            'loans_today' => 'Lượt mượn hôm nay',
            'returns_today' => 'Lượt trả hôm nay',
            'fines_collected_today' => 'Tiền phạt thu hôm nay',
            'loans_this_month' => 'Lượt mượn trong tháng',
            'loans_in_period' => 'Lượt mượn trong kỳ',
            'returns_in_period' => 'Lượt trả trong kỳ',
            'readers_created_in_period' => 'Độc giả tạo trong kỳ',
            'fines_collected_in_period' => 'Tiền phạt thu trong kỳ',
        ];

        return response()->streamDownload(function () use ($stats, $labels, $from, $to) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Báo cáo thống kê thư viện'], ';');
            fputcsv($output, ['Từ ngày', $from->toDateString()], ';');
            fputcsv($output, ['Đến ngày', $to->toDateString()], ';');
            fputcsv($output, ['Chỉ số', 'Giá trị'], ';');

            foreach ($labels as $key => $label) {
                fputcsv($output, [$label, $stats[$key]], ';');
            }

            fclose($output);
        }, "lms-report-{$from->toDateString()}-{$to->toDateString()}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function dashboardStatistics(Carbon $from, Carbon $to): array
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $finePaymentsAvailable = Schema::hasTable('fine_payments');

        return [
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
            'total_fine_collected' => $finePaymentsAvailable ? FinePayment::sum('amount') : 0,
            'fines_collected_today' => $finePaymentsAvailable
                ? FinePayment::where('paid_at', '>=', $todayStart)->sum('amount')
                : 0,
            'loans_today' => BorrowRecord::where('borrow_date', '>=', $todayStart)->count(),
            'returns_today' => BorrowDetail::where('actual_return_date', '>=', $todayStart)->count(),
            'loans_this_month' => BorrowRecord::where('borrow_date', '>=', $now->copy()->startOfMonth())->count(),
            'loans_in_period' => BorrowRecord::whereBetween('borrow_date', [$from, $to])->count(),
            'returns_in_period' => BorrowDetail::whereBetween('actual_return_date', [$from, $to])->count(),
            'readers_created_in_period' => User::where('role', 'reader')
                ->whereBetween('created_at', [$from, $to])
                ->count(),
            'fines_collected_in_period' => $finePaymentsAvailable
                ? FinePayment::whereBetween('paid_at', [$from, $to])->sum('amount')
                : 0,
        ];
    }
}
