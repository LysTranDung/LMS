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

    public function finePaymentAllocations()
    {
        return $this->hasMany(FinePaymentAllocation::class);
    }

    public function getPaidFineAmountAttribute(): string
    {
        $amount = $this->relationLoaded('finePaymentAllocations')
            ? $this->finePaymentAllocations->sum('amount')
            : $this->finePaymentAllocations()->sum('amount');

        return number_format((float) $amount, 2, '.', '');
    }

    public function getOutstandingFineAmountAttribute(): string
    {
        $outstanding = max(0, (float) $this->fine_amount - (float) $this->paid_fine_amount);

        return number_format($outstanding, 2, '.', '');
    }
}
