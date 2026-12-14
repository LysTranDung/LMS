@extends('layoutmaster')

@section('title', ($book->title ?? 'Chi tiết sách') . ' — Lamplight')

@section('page-title', $book->title ?? 'Chi Tiết Đầu Sách')
@section('page-subtitle', 'Thông tin xuất bản và số lượng cuốn sách khả dụng.')

@section('header-actions')
    @auth
        @if(auth()->user()->hasPermission('books.update'))
            <a href="{{ url('/books/' . $book->id . '/edit') }}" class="btn btn-editorial-outline">Chỉnh sửa</a>
        @endif
    @endauth
    <a href="{{ url('/books') }}" class="btn btn-editorial-outline">&larr; Quay lại danh sách</a>
@endsection

@section('content')
<div style="display: grid; grid-template-columns: {{ auth()->check() && auth()->user()->hasPermission('book_copies.manage') ? '2fr 1fr' : '1fr' }}; gap: 1.5rem;">
    <div>
        <div class="card" style="margin-bottom: 1.5rem;">
            <div class="card-header">Thông tin chi tiết</div>
            <div class="card-body">
                <table class="table" style="margin-bottom: 1.5rem;">
                    <tbody>
                        <tr><th style="width: 180px;">Tên đầu sách:</th><td><strong>{{ $book->title }}</strong></td></tr>
                        <tr><th>Thể loại:</th><td><span class="badge text-bg-warning">{{ $book->category->name ?? 'N/A' }}</span></td></tr>
                        <tr><th>Tác giả:</th><td>{{ $book->author }}</td></tr>
                        <tr><th>Nhà xuất bản:</th><td>{{ $book->publisher ?? 'N/A' }} ({{ $book->publish_year ?? 'N/A' }})</td></tr>
                        <tr><th>Giá gốc đền bù:</th><td><strong style="color: var(--danger);">{{ number_format($book->base_price) }} VNĐ</strong></td></tr>
                        <tr><th>Tổng số / Khả dụng:</th><td>{{ $book->total_quantity }} cuốn / <span class="badge text-bg-primary">{{ $book->available_quantity }} khả dụng</span></td></tr>
                    </tbody>
                </table>

                <h4 style="font-size: 1rem; margin-bottom: 0.5rem;">Tóm tắt nội dung:</h4>
                <p style="color: var(--ink-secondary); font-size: 0.95rem;">{{ $book->summary ?? 'Chưa có thông tin tóm tắt.' }}</p>

                @auth
                    @if(auth()->user()->hasPermission('bookshelf.manage'))
                        <form action="{{ route('web.bookshelves.store') }}" method="POST" style="margin-top: 1.5rem;">
                            @csrf
                            <input type="hidden" name="book_id" value="{{ $book->id }}">
                            <button type="submit" class="btn btn-editorial" {{ $book->available_quantity == 0 ? 'disabled' : '' }}>
                                + Thêm vào kệ sách cá nhân
                            </button>
                        </form>
                    @endif
                @endauth
            </div>
        </div>
    </div>

    @auth
    @if(auth()->user()->hasPermission('book_copies.manage'))
    <div>
        <div class="card">
            <div class="card-header">Danh sách cuốn sách (Barcodes)</div>
            <div class="card-body" style="padding: 0;">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã vạch</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($book->copies ?? [] as $copy)
                                <tr>
                                    <td><code>{{ $copy->barcode }}</code></td>
                                    <td>
                                        <span class="badge {{ $copy->status === 'available' ? 'text-bg-primary' : '' }}">
                                            {{ $copy->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="2" style="text-align: center;">Chưa sinh mã vạch vật lý.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif
                @endauth
            </div>
        </div>
    </div>
</div>
@endsection