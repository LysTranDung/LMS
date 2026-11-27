@extends('layoutmaster')

@section('title', 'Quản lý thể loại — Lamplight')

@section('page-title', 'Danh Mục Thể Loại Sách')
@section('page-subtitle', 'Phân loại các danh mục tài liệu và số lượng đầu sách tương ứng.')

@section('content')
<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;">
    <div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên thể loại</th>
                        <th>Mô tả</th>
                        <th>Số lượng sách</th>
                        @auth
                            @if(in_array(auth()->user()->role, ['admin', 'librarian']))
                                <th>Hành động</th>
                            @endif
                        @endauth
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories ?? [] as $category)
                        <tr>
                            <td>#{{ $category->id }}</td>
                            <td><strong>{{ $category->name }}</strong></td>
                            <td>{{ $category->description ?? 'N/A' }}</td>
                            <td><span class="badge text-bg-warning">{{ $category->books_count ?? 0 }} đầu sách</span></td>
                            @auth
                                @if(in_array(auth()->user()->role, ['admin', 'librarian']))
                                    <td>
                                        <form action="{{ route('web.categories.destroy', $category->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa thể loại này?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-editorial-outline" style="padding: 0.2rem 0.5rem; font-size: 0.78rem; color: var(--danger); border-color: var(--danger);">Xóa</button>
                                        </form>
                                    </td>
                                @endif
                            @endauth
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->check() && in_array(auth()->user()->role, ['admin', 'librarian']) ? 5 : 4 }}" style="text-align: center;">Chưa có thể loại nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @auth
    @if(in_array(auth()->user()->role, ['admin', 'librarian']))
    <div>
        <div class="card">
            <div class="card-header">Thêm thể loại mới</div>
            <div class="card-body">
                <form action="{{ route('web.categories.store') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="name">Tên thể loại (*)</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="VD: Công nghệ thông tin" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="description">Mô tả ngắn</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>

                    <button type="submit" class="btn btn-editorial" style="width: 100%;">Thêm thể loại</button>
                </form>
            </div>
            @endif
            @endauth
        </div>
    </div>
</div>
@endsection