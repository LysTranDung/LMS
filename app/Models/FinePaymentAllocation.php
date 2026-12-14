<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinePaymentAllocation extends Model
{
    protected $fillable = [
        'fine_payment_id',
        'borrow_detail_id',
        'description',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function finePayment()
    {
        return $this->belongsTo(FinePayment::class);
    }

    public function borrowDetail()
    {
        return $this->belongsTo(BorrowDetail::class);
    }
}
