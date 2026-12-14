@extends('layoutmaster')

@section('title', 'Danh mục sách — Lamplight')

@section('page-title', 'Danh Mục Đầu Sách')
@section('page-subtitle', 'Tra cứu toàn bộ tài liệu, lọc theo thể loại và kiểm tra số lượng khả dụng.')

@section('header-actions')
    @auth
        @if(auth()->user()->hasPermission('books.create'))
            <a href="{{ url('/books/create') }}" class="btn btn-editorial">+ Thêm đầu sách mới</a>
        @endif
    @endauth
@endsection

@section('content')
<div class="card" style="margin-bottom: 2rem;">
    <div class="card-body">
        <form action="{{ url('/books') }}" method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <div style="flex: 2; min-width: 240px;">
                <label class="form-label" for="search">Từ khóa tìm kiếm</label>
                <input type="text" id="search" name="search" class="form-control" placeholder="Tên sách, tác giả, nhà xuất bản..." value="{{ request('search') }}">
            </div>
            <div style="flex: 1; min-width: 180px;">
                <label class="form-label" for="category_id">Thể loại</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">-- Tất cả thể loại --</option>
                    @foreach($categories ?? [] as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-editorial">Tìm kiếm</button>
            </div>
        </form>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1.25rem;">
    @forelse($books ?? [] as $book)
        <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
            <div class="card-body">
                <span class="badge text-bg-warning" style="margin-bottom: 0.5rem;">{{ $book->category->name ?? 'Chưa phân loại' }}</span>
                <h3 style="font-size: 1.1rem; margin: 0.4rem 0 0.2rem;">
                    <a href="{{ url('/books/' . $book->id) }}" style="text-decoration: none;">{{ $book->title }}</a>
                </h3>
                <p style="font-size: 0.88rem; color: var(--ink-secondary); margin: 0 0 0.75rem;">Tác giả: {{ $book->author }}</p>
                <p style="font-size: 0.85rem; color: var(--ink-secondary); display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                    {{ $book->summary ?? 'Chưa có thông tin tóm tắt nội dung.' }}
                </p>
            </div>
            <div style="padding: 0.8rem 1.15rem; background: var(--bg-subtle); border-top: 1px solid var(--line-soft); display: flex; justify-content: space-between; align-items: center;">
                <span class="badge {{ $book->available_quantity > 0 ? 'text-bg-primary' : '' }}" style="{{ $book->available_quantity == 0 ? 'border-color: var(--danger); color: var(--danger);' : '' }}">
                    {{ $book->available_quantity > 0 ? 'Còn ' . $book->available_quantity . ' cuốn' : 'Hết sách' }}
                </span>
                <a href="{{ url('/books/' . $book->id) }}" class="btn btn-editorial-outline" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">Xem chi tiết</a>
            </div>
        </div>
    @empty
        <div style="grid-column: 1 / -1; text-align: center; padding: 3rem 0; color: var(--ink-secondary);">
            <p>Không tìm thấy đầu sách nào phù hợp.</p>
        </div>
    @endforelse
</div>
<div style="margin-top: 1.5rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
    <span style="color: var(--ink-secondary);">Hiển thị {{ $books->firstItem() ?? 0 }}–{{ $books->lastItem() ?? 0 }} trong tổng số {{ $books->total() }} đầu sách</span>
    {{ $books->withQueryString()->links() }}
</div>
@endsection