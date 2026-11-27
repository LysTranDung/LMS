<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BorrowDetail extends Model
{
    use HasFactory;

    protected $table = 'borrow_details';

    protected $fillable = [
        'borrow_record_id',
        'book_copy_id',
        'actual_return_date',
        'condition_on_return',
        'fine_amount',
    ];

    protected $casts = [
        'actual_return_date' => 'datetime',
        'fine_amount' => 'decimal:2',
    ];

    public function borrowRecord()
    {
        return $this->belongsTo(BorrowRecord::class, 'borrow_record_id');
    }

    public function bookCopy()
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }
}