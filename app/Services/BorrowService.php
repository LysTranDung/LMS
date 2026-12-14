<?php

namespace App\Services;

use App\Models\BookCopy;
use App\Models\BorrowDetail;
use App\Models\BorrowRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BorrowService
{
    /**
     * Lập phiếu mượn sách (Có lock chống mượn trùng)
     */
    public function createBorrowRecord(string $studentCode, array $barcodes, int $librarianId): BorrowRecord
    {
        return DB::transaction(function () use ($studentCode, $barcodes, $librarianId) {
            $barcodes = array_values(array_unique(array_filter($barcodes)));
            if (count($barcodes) === 0) {
                abort(422, 'Vui lòng nhập ít nhất một mã vạch sách.');
            }
            if (count($barcodes) > config('library.max_borrow_books', 3)) {
                abort(422, 'Mỗi phiếu chỉ được mượn tối đa '.config('library.max_borrow_books', 3).' cuốn.');
            }

            $student = User::where('student_code', $studentCode)->lockForUpdate()->first();

            if (! $student) {
                abort(404, 'Mã sinh viên không tồn tại.');
            }

            if ($student->role !== 'reader') {
                abort(422, 'Chỉ tài khoản độc giả mới được lập phiếu mượn.');
            }

            if ($student->status !== 'active') {
                abort(403, 'Tài khoản độc giả không hoạt động.');
            }

            if (! $student->card_expiration_date) {
                abort(403, 'Độc giả chưa được cấp thẻ thư viện.');
            }

            if (Carbon::parse($student->card_expiration_date)->endOfDay()->isPast()) {
                abort(403, 'Thẻ thư viện đã hết hạn.');
            }

            if ($student->unpaid_fine > 0) {
                abort(400, 'Độc giả đang nợ '.number_format($student->unpaid_fine).'đ tiền phạt. Hãy thanh toán trước!');
            }

            $hasOverdueLoans = BorrowRecord::where('user_id', $student->id)
                ->whereIn('status', ['borrowing', 'overdue'])
                ->where('due_date', '<', Carbon::now())
                ->exists();

            if ($hasOverdueLoans) {
                abort(403, 'Độc giả đang có sách quá hạn chưa trả.');
            }

            $currentBorrowCount = BorrowDetail::whereNull('actual_return_date')
                ->whereHas('borrowRecord', function ($query) use ($student) {
                    $query->where('user_id', $student->id)
                        ->whereIn('status', ['borrowing', 'overdue']);
                })
                ->count();

            if ($currentBorrowCount + count($barcodes) > config('library.max_borrow_books', 3)) {
                abort(400, 'Độc giả đã đạt giới hạn số sách được mượn cùng lúc.');
            }

            $borrowRecord = BorrowRecord::create([
                'user_id' => $student->id,
                'librarian_id' => $librarianId,
                'borrow_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays(config('library.borrow_duration_days', 14)),
                'status' => 'borrowing',
            ]);

            foreach ($barcodes as $barcode) {
                $copy = BookCopy::where('barcode', $barcode)
                    ->where('status', 'available')
                    ->lockForUpdate()
                    ->first();

                if (! $copy) {
                    abort(409, "Cuốn sách mã vạch {$barcode} không sẵn sàng để mượn.");
                }

                BorrowDetail::create([
                    'borrow_record_id' => $borrowRecord->id,
                    'book_copy_id' => $copy->id,
                    'condition_on_return' => null,
                ]);

                $copy->update(['status' => 'borrowed']);
                $copy->book()->decrement('available_quantity');
            }

            return $borrowRecord;
        });
    }

    /**
     * Xử lý trả sách và tính tiền phạt chính xác
     */
    public function returnBookCopy(string $barcode, string $condition): BorrowDetail
    {
        return DB::transaction(function () use ($barcode, $condition) {
            $copy = BookCopy::where('barcode', $barcode)->lockForUpdate()->first();

            if (! $copy || $copy->status !== 'borrowed') {
                abort(409, 'Cuốn sách không ở trạng thái đang mượn.');
            }

            $detail = BorrowDetail::where('book_copy_id', $copy->id)
                ->whereNull('actual_return_date')
                ->lockForUpdate()
                ->first();

            if (! $detail) {
                abort(404, 'Không tìm thấy chi tiết mượn sách.');
            }

            $now = Carbon::now();
            $dueDate = Carbon::parse($detail->borrowRecord->due_date);
            $fine = 0;

            // 1. Phạt trễ hạn
            if ($now->gt($dueDate)) {
                $daysLate = (int) ceil($dueDate->diffInHours($now) / 24);
                $fine += $daysLate * config('library.late_fee_per_day', 5000);
            }

            // 2. Phạt hỏng/mất sách dựa vào base_price
            $basePrice = $copy->book->base_price ?? 100000;
            $rate = config("library.damage_rates.{$condition}", 0);
            $fine += $basePrice * $rate;

            $detail->update([
                'actual_return_date' => $now,
                'condition_on_return' => $condition,
                'fine_amount' => $fine,
            ]);

            $newStatus = match ($condition) {
                'lost' => 'lost',
                'severely_damaged' => 'maintenance',
                default => 'available',
            };
            $copy->update(['status' => $newStatus]);

            if ($newStatus === 'available') {
                $copy->book()->increment('available_quantity');
            }

            if ($fine > 0) {
                $detail->borrowRecord->reader->increment('unpaid_fine', $fine);
            }

            // Đóng phiếu mượn nếu tất cả các cuốn trong phiếu đã trả xong
            $hasUnreturned = BorrowDetail::where('borrow_record_id', $detail->borrow_record_id)
                ->whereNull('actual_return_date')
                ->exists();

            if (! $hasUnreturned) {
                $detail->borrowRecord->update(['status' => 'returned']);
            } elseif ($detail->borrowRecord->due_date && $now->gt($detail->borrowRecord->due_date)) {
                $detail->borrowRecord->update(['status' => 'overdue']);
            }

            return $detail;
        });
    }
}
