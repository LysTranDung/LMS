@extends('layoutmaster')

@section('title', 'Quản lý tài khoản — Lamplight')

@section('page-title', 'Quản Lý Người Dùng & Độc Giả')
@section('page-subtitle', 'Danh sách tài khoản sinh viên, thủ thư và quản trị viên hệ thống.')

@section('header-actions')
    <a href="{{ url('/users/create') }}" class="btn btn-editorial">+ Tạo tài khoản mới</a>
@endsection

@section('content')
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-body">
        <form action="{{ url('/users') }}" method="GET" style="display: flex; gap: 1rem;">
            <input type="text" name="search" class="form-control" placeholder="Tìm tên, mã sinh viên, email..." value="{{ request('search') }}">
            <select name="role" class="form-select" style="width: 180px;">
                <option value="">-- Tất cả vai trò --</option>
                <option value="reader" {{ request('role') == 'reader' ? 'selected' : '' }}>Độc giả (Sinh viên)</option>
                <option value="librarian" {{ request('role') == 'librarian' ? 'selected' : '' }}>Thủ thư</option>
                <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
            </select>
            <button type="submit" class="btn btn-editorial">Lọc</button>
        </form>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Mã SV / NV</th>
                <th>Họ và tên</th>
                <th>Email</th>
                <th>Vai trò</th>
                <th>Nợ phạt</th>
                <th>Hạn thẻ</th>
                <th>Hành động</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users ?? [] as $user)
                <tr>
                    <td><code>{{ $user->student_code ?? $user->employee_code ?? 'N/A' }}</code></td>
                    <td><strong>{{ $user->full_name }}</strong></td>
                    <td>{{ $user->email }}</td>
                    <td><span class="badge text-bg-primary">{{ $user->role }}</span></td>
                    <td><strong style="color: var(--danger);">{{ number_format($user->unpaid_fine) }}đ</strong></td>
                    <td>{{ $user->card_expiration_date ?? 'N/A' }}</td>
                    <td>
                        <a href="{{ url('/users/' . $user->id) }}" class="btn btn-editorial-outline" style="padding: 0.2rem 0.5rem; font-size: 0.78rem;">Chi tiết</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align: center;">Không có dữ liệu người dùng.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top: 1rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
    <span style="color: var(--ink-secondary);">Hiển thị {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} trong tổng số {{ $users->total() }} tài khoản</span>
    {{ $users->withQueryString()->links() }}
</div>
@endsection