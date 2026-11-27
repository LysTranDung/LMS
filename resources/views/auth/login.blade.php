@extends('layoutmaster')

@section('title', 'Đăng nhập — Lamplight')

@section('page-title', 'Đăng Nhập Hệ Thống')
@section('page-subtitle', 'Sử dụng tài khoản email được cấp để truy cập vào hệ thống quản lý thư viện.')

@section('header-actions')
    <a href="{{ route('home') }}" class="btn btn-editorial-outline">Về trang chủ</a>
@endsection

@section('content')
<div style="max-width: 440px; margin: 0 auto; padding: 1rem 0 3rem;">
    <div class="card">
        <div class="card-header">Thông tin xác thực</div>
        <div class="card-body">
            <form action="{{ route('login.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="identifier">Email / Mã sinh viên / Mã nhân viên</label>
                    <input type="text" id="identifier" name="identifier" class="form-control" placeholder="Email hoặc mã tài khoản" value="{{ old('identifier') }}" autocomplete="username" required autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
                </div>

                <div class="form-group" style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; cursor: pointer;">
                        <input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập
                    </label>
                </div>

                <button type="submit" class="btn btn-editorial" style="width: 100%; margin-top: 0.5rem;">
                    Đăng nhập hệ thống
                </button>
            </form>
        </div>
    </div>
</div>
@endsection