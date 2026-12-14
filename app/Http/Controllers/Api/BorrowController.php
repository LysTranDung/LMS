<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BorrowRecord;
use App\Services\BorrowService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class BorrowController extends Controller
{
    protected BorrowService $borrowService;

    public function __construct(BorrowService $borrowService)
    {
        $this->borrowService = $borrowService;
    }

    /**
     * 1. Lấy danh sách phiếu mượn (Dành cho Thủ thư & Admin)
     * GET /api/borrows
     */
    public function index(Request $request)
    {
        $query = BorrowRecord::with(['reader', 'librarian', 'details.bookCopy.book']);

        // Lọc theo trạng thái phiếu (active, returned, overdue)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Tìm kiếm theo Mã sinh viên hoặc Tên độc giả
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('reader', function ($q) use ($search) {
                $q->where('student_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%");
            });
        }

        $records = $query->orderBy('id', 'desc')->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $records,
        ], 200);
    }

    /**
     * 2. Xem chi tiết 1 phiếu mượn
     * GET /api/borrows/{id}
     */
    public function show($id)
    {
        $record = BorrowRecord::with(['reader', 'librarian', 'details.bookCopy.book'])->find($id);

        if (! $record) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy phiếu mượn trong hệ thống.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $record,
        ], 200);
    }

    /**
     * 3. Lập phiếu mượn sách mới (Check-out)
     * POST /api/borrows
     */
    public function store(Request $request)
    {
        $maxBorrowBooks = config('library.max_borrow_books', 3);
        $request->validate([
            'student_code' => 'required|string',
            'barcodes' => ['required', 'array', 'min:1', 'max:'.$maxBorrowBooks],
            'barcodes.*' => 'required|string',
        ], [
            'student_code.required' => 'Vui lòng nhập Mã sinh viên.',
            'barcodes.required' => 'Vui lòng quét ít nhất 1 mã vạch sách.',
            'barcodes.max' => "Mỗi lần chỉ được phép mượn tối đa {$maxBorrowBooks} cuốn sách.",
        ]);

        try {
            $record = $this->borrowService->createBorrowRecord(
                $request->student_code,
                $request->barcodes,
                $request->user()->id
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Lập phiếu mượn sách thành công.',
                'data' => $record->load('details.bookCopy.book'),
            ], 201);
        } catch (HttpExceptionInterface $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    /**
     * 4. Xử lý trả sách & tính tiền phạt (Check-in)
     * POST /api/borrows/return
     */
    public function returnBook(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string',
            'condition_on_return' => 'required|in:intact,slightly_damaged,severely_damaged,lost',
        ], [
            'barcode.required' => 'Vui lòng nhập mã vạch cuốn sách trả.',
            'condition_on_return.required' => 'Vui lòng chọn tình trạng sách khi nhận lại.',
        ]);

        try {
            $detail = $this->borrowService->returnBookCopy(
                $request->barcode,
                $request->condition_on_return
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Trả sách và cập nhật tình trạng thành công.',
                'data' => $detail->load('bookCopy.book', 'borrowRecord.reader'),
            ], 200);
        } catch (HttpExceptionInterface $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    /**
     * 5. Lịch sử mượn trả của độc giả đang đăng nhập
     * GET /api/borrows/my-loans
     */
    public function myLoans(Request $request)
    {
        $records = BorrowRecord::with(['details.bookCopy.book'])
            ->where('user_id', $request->user()->id)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return response()->json([
            'status' => 'success',
            'data' => $records,
        ], 200);
    }

    /**
     * 6. Độc giả / Thủ thư xin gia hạn phiếu mượn (+7 ngày)
     * POST /api/borrows/{id}/extend
     */
    public function extendLoan(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $record = BorrowRecord::whereKey($id)->lockForUpdate()->first();

            if (! $record) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không tìm thấy phiếu mượn.',
                ], 404);
            }

            if ($request->user()->hasPermission('self_loans.extend')
                && ! $request->user()->hasPermission('loans.manage')
                && (int) $record->user_id !== (int) $request->user()->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Bạn không có quyền gia hạn phiếu mượn này.',
                ], 403);
            }

            if ($record->status !== 'borrowing') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Phiếu mượn này đã hoàn tất, không thể gia hạn.',
                ], 400);
            }

            if (Carbon::now()->gt($record->due_date)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Phiếu mượn đã quá hạn. Vui lòng mang sách tới quầy trả hoặc nộp phạt!',
                ], 400);
            }

            $extensionDays = config('library.loan_extension_days', 7);
            $maxExtensions = config('library.max_loan_extensions', 1);
            $initialDueDate = $record->borrow_date->copy()
                ->addDays(config('library.borrow_duration_days', 14));
            $lastDueDateBeforeExtension = $initialDueDate->copy()
                ->addDays($extensionDays * max(0, $maxExtensions - 1))
                ->addMinute();

            if ($maxExtensions < 1 || $record->due_date->greaterThan($lastDueDateBeforeExtension)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Phiếu mượn đã sử dụng hết số lần gia hạn cho phép.',
                ], 409);
            }

            $newDueDate = $record->due_date->copy()->addDays($extensionDays);
            $record->update(['due_date' => $newDueDate]);

            return response()->json([
                'status' => 'success',
                'message' => "Đã gia hạn mượn sách thành công đến ngày {$newDueDate->format('d/m/Y')}.",
                'data' => $record,
            ], 200);
        });
    }
}
