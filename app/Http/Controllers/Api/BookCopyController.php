<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\BookCopyInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookCopyController extends Controller
{
    public function index(Request $request)
    {
        $query = BookCopy::with('book');

        if ($request->has('barcode')) {
            $query->where('barcode', $request->barcode);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return response()->json(['status' => 'success', 'data' => $query->paginate(15)], 200);
    }

    // Sinh mã vạch hàng loạt cho một đầu sách
    public function generateCopies(Request $request, BookCopyInventoryService $inventory)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
            'quantity' => 'required|integer|min:1|max:50',
        ]);

        $book = Book::findOrFail($request->book_id);
        $createdCopies = $inventory->addCopies($book, (int) $request->quantity);

        return response()->json(['status' => 'success', 'data' => $createdCopies], 201);
    }

    public function showByBarcode($barcode)
    {
        $copy = BookCopy::with('book.category')->where('barcode', $barcode)->first();

        if (! $copy) {
            return response()->json(['status' => 'error', 'message' => 'Barcode not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $copy], 200);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:available,maintenance,lost',
        ]);

        $copy = DB::transaction(function () use ($id, $validated) {
            $copy = BookCopy::query()->lockForUpdate()->find($id);

            if (! $copy) {
                abort(404, 'Không tìm thấy cuốn sách vật lý.');
            }

            if ($copy->status === 'borrowed') {
                abort(409, 'Không thể đổi trạng thái cuốn sách đang được mượn.');
            }

            $oldStatus = $copy->status;
            $newStatus = $validated['status'];
            if ($oldStatus === $newStatus) {
                return $copy;
            }

            $copy->update(['status' => $newStatus]);
            if ($oldStatus === 'available' && $newStatus !== 'available') {
                $copy->book()->decrement('available_quantity');
            } elseif ($oldStatus !== 'available' && $newStatus === 'available') {
                $copy->book()->increment('available_quantity');
            }

            return $copy->fresh();
        });

        return response()->json(['status' => 'success', 'data' => $copy]);
    }
}
