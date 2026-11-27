<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookCopyInventoryService
{
    public function addCopies(Book $book, int $quantity): array
    {
        return DB::transaction(function () use ($book, $quantity) {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->id);
            $copies = [];

            for ($index = 0; $index < $quantity; $index++) {
                $copy = BookCopy::create([
                    'book_id' => $lockedBook->id,
                    'barcode' => 'TMP-'.Str::uuid(),
                    'status' => 'available',
                ]);
                $copy->update(['barcode' => 'BAR-'.$lockedBook->id.'-'.$copy->id]);
                $copies[] = $copy;
            }

            $lockedBook->increment('total_quantity', $quantity);
            $lockedBook->increment('available_quantity', $quantity);

            return $copies;
        });
    }
}
