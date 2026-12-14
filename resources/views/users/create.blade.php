@extends('layoutmaster')

@section('title', 'Tạo tài khoản — Lamplight')

@section('page-title', 'Tạo Tài Khoản Mới')
@section('page-subtitle', 'Cấp tài khoản mới cho sinh viên độc giả hoặc nhân viên thư viện.')

@section('header-actions')
    <a href="{{ url('/users') }}" class="btn btn-editorial-outline">&larr; Hủy & quay lại</a>
@endsection

@section('content')
<div style="max-width: 600px;">
    <div class="card">
        <div class="card-header">Thông tin tài khoản mới</div>
        <div class="card-body">
            <form action="{{ route('web.users.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="full_name">Họ và tên (*)</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Địa chỉ Email (*)</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Mật khẩu (*)</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Vai trò (*)</label>
                    <select id="role" name="role" class="form-select" required>
                        <option value="reader">Độc giả (Sinh viên)</option>
                        @if(auth()->user()->hasPermission('users.update'))
                            <option value="librarian">Thủ thư</option>
                            <option value="admin">Quản trị viên (Admin)</option>
                        @endif
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="student_code">Mã sinh viên (Nếu là độc giả)</label>
                    <input type="text" id="student_code" name="student_code" class="form-control" placeholder="VD: SV68001" value="{{ old('student_code') }}">
                </div>

                <button type="submit" class="btn btn-editorial" style="margin-top: 1rem;">Tạo người dùng</button>
            </form>
        </div>
    </div>
</div>
@endsection