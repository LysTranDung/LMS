@extends('layoutmaster')

@section('title', 'Thêm sách mới — Lamplight')

@section('page-title', 'Thêm Đầu Sách Mới')
@section('page-subtitle', 'Khai báo thông tin chi tiết đầu sách mới vào cơ sở dữ liệu hệ thống.')

@section('header-actions')
    <a href="{{ url('/books') }}" class="btn btn-editorial-outline">&larr; Hủy & quay lại</a>
@endsection

@section('content')
<div style="max-width: 680px;">
    <div class="card">
        <div class="card-header">Biểu mẫu khai báo sách</div>
        <div class="card-body">
            <form action="{{ route('web.books.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="title">Tên đầu sách (*)</label>
                    <input type="text" id="title" name="title" class="form-control" value="{{ old('title') }}" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="category_id">Thể loại (*)</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">-- Chọn thể loại --</option>
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="author">Tác giả (*)</label>
                    <input type="text" id="author" name="author" class="form-control" value="{{ old('author') }}" required>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label" for="publisher">Nhà xuất bản</label>
                        <input type="text" id="publisher" name="publisher" class="form-control" value="{{ old('publisher') }}">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="publish_year">Năm xuất bản</label>
                        <input type="number" id="publish_year" name="publish_year" class="form-control" placeholder="2024" value="{{ old('publish_year') }}">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label" for="base_price">Giá gốc đền bù (VNĐ) (*)</label>
                        <input type="number" id="base_price" name="base_price" class="form-control" placeholder="100000" value="{{ old('base_price') }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="total_quantity">Số lượng nhập ban đầu (*)</label>
                        <input type="number" id="total_quantity" name="total_quantity" class="form-control" min="1" value="{{ old('total_quantity', 1) }}" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="summary">Tóm tắt nội dung sách</label>
                    <textarea id="summary" name="summary" class="form-control" rows="4">{{ old('summary') }}</textarea>
                </div>

                <button type="submit" class="btn btn-editorial" style="margin-top: 1rem;">Tạo đầu sách mới</button>
            </form>
        </div>
    </div>
</div>
@endsection