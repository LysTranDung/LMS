<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PasswordVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WebAuthController extends Controller
{
    /**
     * Hiển thị màn hình giao diện Đăng nhập
     */
    public function showLoginForm()
    {
        // Nếu đã đăng nhập trước đó, tự động chuyển hướng tới trang chức năng theo vai trò
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    /**
     * Xử lý Đăng nhập phiên làm việc Web (Session Auth)
     */
    public function login(Request $request)
    {
        // Tự động nhận dạng tên trường nhập từ View (hỗ trợ cả 'identifier' và 'email')
        $field = $request->has('identifier') ? 'identifier' : 'email';

        // 1. Validate dữ liệu đầu vào
        $request->validate([
            $field => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            "{$field}.required" => 'Vui lòng nhập Email, Mã sinh viên hoặc Mã nhân viên.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $loginInput = trim($request->input($field));
        $password = $request->input('password');

        // 2. Tra cứu tài khoản theo Email, Mã sinh viên (student_code) hoặc Mã nhân viên (employee_code)
        $user = User::where('email', $loginInput)
            ->orWhere('student_code', $loginInput)
            ->orWhere('employee_code', $loginInput)
            ->first();

        // 3. Đối soát mật khẩu trực tiếp với thuộc tính password_hash trong CSDL
        if (! $user || ! PasswordVerifier::check($user, $password)) {
            return back()->withErrors([
                $field => 'Thông tin đăng nhập (Email/Mã tài khoản hoặc mật khẩu) không chính xác.',
            ])->onlyInput($field);
        }

        // 4. Kiểm tra trạng thái hoạt động của tài khoản (status must be 'active')
        if ($user->status !== 'active') {
            return back()->withErrors([
                $field => 'Tài khoản của bạn đã bị ngưng hoạt động, khóa hoặc hết hạn thẻ.',
            ])->onlyInput($field);
        }

        // 5. Khởi tạo Session đăng nhập và tái tạo Session ID để bảo mật
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // 6. Điều hướng theo vai trò (Role-based redirect)
        return $this->redirectBasedOnRole($user->role)
            ->with('success', 'Đăng nhập thành công! Chào mừng '.$user->full_name);
    }

    /**
     * Xử lý Đăng xuất khỏi hệ thống
     */
    public function logout(Request $request)
    {
        Auth::logout();

        // Hủy bỏ Session và tái tạo CSRF Token
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Bạn đã đăng xuất khỏi hệ thống thành công.');
    }

    /**
     * Điều hướng trang đích dựa theo vai trò (Admin / Librarian / Reader)
     */
    protected function redirectBasedOnRole(string $role)
    {
        return match ($role) {
            'admin' => redirect()->intended('/dashboard/stats'),
            'librarian' => redirect()->intended('/borrows'),
            default => redirect()->intended('/books'),
        };
    }
}
