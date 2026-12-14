<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\BookCopyInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('publisher', 'like', "%{$search}%");
            });
        }

        $books = $query->paginate(12);

        return response()->json(['status' => 'success', 'data' => $books], 200);
    }

    public function store(Request $request, BookCopyInventoryService $inventory)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'author' => 'required|string|max:150',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer',
            'base_price' => 'required|numeric|min:0',
            'total_quantity' => 'required|integer|min:1',
            'summary' => 'nullable|string',
        ]);

        $quantity = $validated['total_quantity'];
        $book = DB::transaction(function () use ($validated, $quantity, $inventory) {
            $validated['total_quantity'] = 0;
            $validated['available_quantity'] = 0;
            $book = Book::create($validated);
            $inventory->addCopies($book, $quantity);

            return $book->fresh();
        });

        return response()->json(['status' => 'success', 'data' => $book], 201);
    }

    public function show($id)
    {
        $book = Book::with('category')->find($id);

        if (! $book) {
            return response()->json(['status' => 'error', 'message' => 'Book not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $book], 200);
    }

    public function destroy($id)
    {
        $book = Book::find($id);
        if (! $book) {
            return response()->json(['status' => 'error', 'message' => 'Book not found.'], 404);
        }

        $hasUnreturnedCopies = BookCopy::where('book_id', $book->id)
            ->whereHas('borrowDetails', fn ($query) => $query->whereNull('actual_return_date'))
            ->exists();

        if ($hasUnreturnedCopies) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete a book while any physical copy is on loan.',
            ], 409);
        }

        $book->delete(); // Soft delete

        return response()->json(['status' => 'success', 'message' => 'Book deleted successfully.'], 200);
    }

    public function update(Request $request, $id)
    {
        $book = Book::find($id);
        if (! $book) {
            return response()->json(['status' => 'error', 'message' => 'Không tìm thấy đầu sách.'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|exists:categories,id',
            'author' => 'sometimes|string|max:150',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer',
            'base_price' => 'sometimes|numeric|min:0',
            'summary' => 'nullable|string',
        ]);

        $book->update($validated);

        return response()->json(['status' => 'success', 'data' => $book]);
    }
}
