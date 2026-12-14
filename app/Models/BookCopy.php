<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookCopy extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'book_copies';

    protected $fillable = [
        'book_id',
        'barcode',
        'status', // available, borrowed, maintenance, lost
    ];

    public function book()
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    public function borrowDetails()
    {
        return $this->hasMany(BorrowDetail::class, 'book_copy_id');
    }
}
