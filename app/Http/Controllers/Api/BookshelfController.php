<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bookshelf;
use Illuminate\Http\Request;

class BookshelfController extends Controller
{
    public function index(Request $request)
    {
        $items = Bookshelf::with('book.category')
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json(['status' => 'success', 'data' => $items], 200);
    }

    public function store(Request $request)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        $userId = $request->user()->id;

        $maxItems = config('library.max_bookshelf_items', 3);
        $currentCount = Bookshelf::where('user_id', $userId)->count();
        if ($currentCount >= $maxItems) {
            return response()->json([
                'status' => 'error',
                'message' => "Bookshelf capacity reached (Maximum {$maxItems} books allowed).",
            ], 400);
        }

        $item = Bookshelf::firstOrCreate([
            'user_id' => $userId,
            'book_id' => $request->book_id,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Book added to your bookshelf.', 'data' => $item], 201);
    }

    public function destroy(Request $request, $bookId)
    {
        Bookshelf::where('user_id', $request->user()->id)
            ->where('book_id', $bookId)
            ->delete();

        return response()->json(['status' => 'success', 'message' => 'Item removed from bookshelf.'], 200);
    }
}
