<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BorrowRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'borrow_records';

    protected $fillable = [
        'user_id',
        'librarian_id',
        'borrow_date',
        'due_date',
        'status',
    ];

    protected $casts = [
        'borrow_date' => 'datetime',
        'due_date' => 'datetime',
    ];

    public function reader()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function librarian()
    {
        return $this->belongsTo(User::class, 'librarian_id');
    }

    public function details()
    {
        return $this->hasMany(BorrowDetail::class, 'borrow_record_id');
    }
}
