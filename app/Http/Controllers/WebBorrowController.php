<?php

namespace App\Http\Controllers;

use App\Models\BookCopy;
use App\Models\BorrowDetail;
use App\Models\BorrowRecord;
use App\Models\User;
use App\Services\BorrowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class WebBorrowController extends Controller
{
    public function index()
    {
        $activeRecords = BorrowRecord::with(['reader', 'details.bookCopy.book'])
            ->whereIn('status', ['borrowing', 'overdue'])
            ->latest('borrow_date')
            ->paginate(15, ['*'], 'loans_page');

        $recentReturns = BorrowDetail::with(['borrowRecord.reader', 'bookCopy.book'])
            ->whereNotNull('actual_return_date')
            ->latest('actual_return_date')
            ->paginate(15, ['*'], 'returns_page');

        return view('borrows.index', compact('activeRecords', 'recentReturns'));
    }

    public function checkout()
    {
        $readers = User::where('role', 'reader')->orderBy('full_name')->get();
        $availableCopies = BookCopy::with('book')
            ->where('status', 'available')
            ->orderBy('barcode')
            ->paginate(15);

        return view('borrows.checkout', compact('readers', 'availableCopies'));
    }

    public function checkin()
    {
        $borrowedDetails = BorrowDetail::with(['borrowRecord.reader', 'bookCopy.book'])
            ->whereNull('actual_return_date')
            ->join('borrow_records', 'borrow_records.id', '=', 'borrow_details.borrow_record_id')
            ->whereIn('borrow_records.status', ['borrowing', 'overdue'])
            ->select('borrow_details.*')
            ->orderBy('borrow_details.id')
            ->paginate(15);

        return view('borrows.checkin', compact('borrowedDetails'));
    }

    public function returnHistory(Request $request)
    {
        $query = BorrowDetail::with(['borrowRecord.reader', 'bookCopy.book'])
            ->whereNotNull('actual_return_date');

        if ($request->filled('date')) {
            $query->whereDate('actual_return_date', $request->date);
        }

        if ($request->filled('student')) {
            $student = trim($request->student);
            $query->whereHas('borrowRecord.reader', function ($readerQuery) use ($student) {
                $readerQuery->where('student_code', 'like', "%{$student}%")
                    ->orWhere('full_name', 'like', "%{$student}%");
            });
        }

        $returns = $query->latest('actual_return_date')->paginate(15)->withQueryString();

        return view('borrows.returns', compact('returns'));
    }

    public function store(Request $request, BorrowService $borrowService): RedirectResponse
    {
        $barcodes = $request->input('barcodes', []);
        if (is_array($barcodes)) {
            $request->merge([
                'barcodes' => array_values(array_unique(array_filter(
                    $barcodes,
                    static fn ($barcode) => $barcode !== null && $barcode !== ''
                ))),
            ]);
        }

        $maxBorrowBooks = config('library.max_borrow_books', 3);
        $validated = $request->validate([
            'student_code' => ['required', 'string', 'exists:users,student_code'],
            'barcodes' => ['required', 'array', 'min:1', 'max:'.$maxBorrowBooks],
            'barcodes.*' => ['required', 'string'],
        ]);

        try {
            $borrowService->createBorrowRecord(
                $validated['student_code'],
                $validated['barcodes'],
                $request->user()->id
            );
        } catch (HttpExceptionInterface $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Lập phiếu mượn sách thành công.');
    }

    public function returnBook(Request $request, BorrowService $borrowService): RedirectResponse
    {
        $validated = $request->validate([
            'barcode' => ['required', 'string', 'exists:book_copies,barcode'],
            'condition_on_return' => ['required', 'in:intact,slightly_damaged,severely_damaged,lost'],
        ]);

        try {
            $detail = $borrowService->returnBookCopy(
                $validated['barcode'],
                $validated['condition_on_return']
            );
        } catch (HttpExceptionInterface $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            'Trả sách thành công. Tiền phạt: '.number_format($detail->fine_amount).' VNĐ.'
        );
    }
}
