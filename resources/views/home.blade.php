@extends('layoutmaster')

@section('title', 'Trang chủ — Lamplight')

@section('page-title', 'Thư Viện Trực Tuyến Lamplight')
@section('page-subtitle', 'Hệ thống tra cứu tài liệu, quản lý kệ sách và hỗ trợ lưu thông mượn trả tự động.')

@section('header-actions')
    @auth
        <span class="badge text-bg-primary">Xin chào, {{ auth()->user()->full_name }}</span>
    @else
        <a href="{{ url('/login') }}" class="btn btn-editorial">Đăng nhập ngay</a>
    @endauth
@endsection

@section('content')
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
    <div class="card">
        <div class="card-header">Tra Cứu Kho Sách</div>
        <div class="card-body">
            <p style="color: var(--ink-secondary); font-size: 0.95rem;">Tìm kiếm hơn 1,000+ đầu sách giáo trình, tài liệu tham khảo và chuyên ngành.</p>
            <a href="{{ url('/books') }}" class="btn btn-editorial-outline" style="width: 100%;">Xem danh mục sách &rarr;</a>
        </div>
    </div>

    @auth
        @if(auth()->user()->hasPermission('self_loans.view'))
            <div class="card">
                <div class="card-header">Kệ Sách Cá Nhân</div>
                <div class="card-body">
                    <p style="color: var(--ink-secondary); font-size: 0.95rem;">Lưu tối đa {{ config('library.max_bookshelf_items', 3) }} cuốn sách vào kệ trực tuyến trước khi đến quầy làm thủ tục mượn.</p>
                    <a href="{{ url('/bookshelves') }}" class="btn btn-editorial-outline" style="width: 100%;">Quản lý kệ sách &rarr;</a>
                </div>
            </div>
        @endif

        @if(auth()->user()->hasPermission('loans.view'))
            <div class="card">
                <div class="card-header">Nghiệp Vụ Quầy Mượn Trả</div>
                <div class="card-body">
                    <p style="color: var(--ink-secondary); font-size: 0.95rem;">Xử lý quét mã vạch mượn sách, nhận trả sách và tự động hạch toán tiền phạt.</p>
                    <a href="{{ url('/borrows') }}" class="btn btn-editorial-outline" style="width: 100%;">Mở quầy lưu thông &rarr;</a>
                </div>
            </div>
        @endif
    @endauth
</div>
@endsection