@extends('layoutmaster')

@section('title', 'Kệ sách của tôi — Lamplight')

@section('page-title', 'Kệ Sách Cá Nhân')
@section('page-subtitle', 'Danh sách các sách bạn đã lưu để chuẩn bị làm thủ tục mượn tại quầy (Tối đa ' . config('library.max_bookshelf_items', 3) . ' cuốn).')

@section('content')
<div class="table-wrap" style="margin-bottom: 2rem;">
    <table class="table">
        <thead>
            <tr>
                <th>Tên đầu sách</th>
                <th>Thể loại</th>
                <th>Tác giả</th>
                <th>Tình trạng tồn kho</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items ?? [] as $item)
                <tr>
                    <td><strong>{{ $item->book->title }}</strong></td>
                    <td><span class="badge text-bg-warning">{{ $item->book->category->name ?? 'N/A' }}</span></td>
                    <td>{{ $item->book->author }}</td>
                    <td>
                        <span class="badge {{ $item->book->available_quantity > 0 ? 'text-bg-primary' : '' }}">
                            {{ $item->book->available_quantity > 0 ? 'Có thể mượn' : 'Đã hết' }}
                        </span>
                    </td>
                    <td>
                        <form action="{{ route('web.bookshelves.destroy', $item->book_id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-editorial-outline" style="padding: 0.25rem 0.6rem; font-size: 0.8rem;">Xóa khỏi kệ</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 2.5rem 0;">
                        Kệ sách của bạn đang trống. Hãy qua trang <a href="{{ url('/books') }}">Danh mục sách</a> để thêm sách!
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection