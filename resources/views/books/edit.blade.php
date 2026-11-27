@extends('layoutmaster')

@section('title', 'Cập nhật sách — Lamplight')

@section('page-title', 'Cập Nhật Thông Tin Sách')
@section('page-subtitle', 'Sửa đổi dữ liệu xuất bản và giá gốc đền bù của đầu sách.')

@section('header-actions')
    <a href="{{ url('/books/' . $book->id) }}" class="btn btn-editorial-outline">&larr; Hủy thay đổi</a>
@endsection

@section('content')
<div style="max-width: 680px;">
    <div class="card">
        <div class="card-header">Chỉnh sửa thông tin ID #{{ $book->id }}</div>
        <div class="card-body">
            <form action="{{ route('web.books.update', $book->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label" for="title">Tên đầu sách (*)</label>
                    <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $book->title) }}" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="category_id">Thể loại (*)</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->id }}" {{ $book->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="author">Tác giả (*)</label>
                    <input type="text" id="author" name="author" class="form-control" value="{{ old('author', $book->author) }}" required>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label" for="base_price">Giá gốc đền bù (VNĐ)</label>
                        <input type="number" id="base_price" name="base_price" class="form-control" value="{{ old('base_price', $book->base_price) }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="publish_year">Năm xuất bản</label>
                        <input type="number" id="publish_year" name="publish_year" class="form-control" value="{{ old('publish_year', $book->publish_year) }}">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="summary">Tóm tắt nội dung sách</label>
                    <textarea id="summary" name="summary" class="form-control" rows="4">{{ old('summary', $book->summary) }}</textarea>
                </div>

                <button type="submit" class="btn btn-editorial">Lưu cập nhật</button>
            </form>
        </div>
    </div>
</div>
@endsection