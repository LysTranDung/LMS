<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    /**
     * 1. Chỉ định tên cột chứa mật khẩu trong CSDL cho Laravel Auth
     */
    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    /**
     * 2. Trả về giá trị chuỗi mật khẩu đã mã hóa từ cột password_hash
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    /**
     * Các cột được phép điền dữ liệu hàng loạt (Mass Assignment)
     */
    protected $fillable = [
        'student_code',
        'employee_code',
        'full_name',
        'email',
        'password_hash',
        'phone',
        'role',
        'card_expiration_date',
        'unpaid_fine',
        'status',
    ];

    /**
     * Ẩn cột mật khẩu và token khi chuyển Model sang mảng/JSON
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * Ép kiểu dữ liệu tự động cho các thuộc tính
     */
    protected $casts = [
        'card_expiration_date' => 'date',
        'unpaid_fine' => 'decimal:2',
    ];

    public function borrowRecords()
    {
        return $this->hasMany(BorrowRecord::class, 'user_id');
    }

    public function finePayments()
    {
        return $this->hasMany(FinePayment::class, 'user_id');
    }
}