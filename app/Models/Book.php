<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'books';

    protected $fillable = [
        'category_id',
        'title',
        'author',
        'publisher',
        'publish_year',
        'base_price',
        'total_quantity',
        'available_quantity',
        'summary',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function copies()
    {
        return $this->hasMany(BookCopy::class, 'book_id');
    }
}
