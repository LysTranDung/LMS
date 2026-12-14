<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinePayment extends Model
{
    protected $fillable = [
        'user_id',
        'paid_by',
        'amount',
        'balance_after_payment',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after_payment' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function allocations()
    {
        return $this->hasMany(FinePaymentAllocation::class);
    }
}
