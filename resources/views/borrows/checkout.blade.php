@extends('layoutmaster')

@section('title', 'Lập phiếu mượn — Lamplight')
@section('page-title', 'Lập Phiếu Mượn Sách')
@section('page-subtitle', 'Check-out từng độc giả và từng mã vạch sách có sẵn.')

@section('header-actions')
    <a href="{{ route('borrows.index') }}" class="btn btn-editorial-outline">&larr; Quầy mượn trả</a>
@endsection

@section('content')
<div class="card" style="max-width: 760px;">
    <div class="card-header">Thông tin phiếu mượn</div>
    <div class="card-body">
        <form action="{{ route('borrows.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label" for="student_code">Độc giả / mã sinh viên (*)</label>
                <input type="text" id="student_code" name="student_code" class="form-control"
                       list="reader-codes" value="{{ old('student_code') }}" placeholder="Nhập hoặc chọn mã sinh viên" required>
                <datalist id="reader-codes">
                    @foreach($readers as $reader)
                        <option value="{{ $reader->student_code }}">{{ $reader->full_name }}</option>
                    @endforeach
                </datalist>
                <span class="form-text">Hệ thống chặn độc giả nợ phạt, thẻ hết hạn, hoặc đang có sách quá hạn.</span>
            </div>

            <div class="form-group">
                <label class="form-label">Mã vạch cuốn sách (*)</label>
                @for($i = 0; $i < 3; $i++)
                    <input type="text" name="barcodes[]" class="form-control" list="available-barcodes"
                           placeholder="Mã vạch cuốn {{ $i + 1 }}{{ $i > 0 ? ' (tùy chọn)' : '' }}"
                           {{ $i === 0 ? 'required' : '' }} value="{{ old('barcodes.' . $i) }}"
                           style="margin-bottom: 0.5rem;">
                @endfor
                <datalist id="available-barcodes">
                    @foreach($availableCopies as $copy)
                        <option value="{{ $copy->barcode }}">{{ $copy->book->title ?? 'Sách' }}</option>
                    @endforeach
                </datalist>
                <span class="form-text">Mỗi phiếu tối đa {{ config('library.max_borrow_books') }} cuốn, thời hạn {{ config('library.borrow_duration_days') }} ngày.</span>
            </div>

            <button type="submit" class="btn btn-editorial" style="width: 100%;">Xác nhận lập phiếu mượn</button>
        </form>
    </div>
</div>
<div style="margin-top: 1rem;">{{ $availableCopies->links() }}</div>

<div class="card" style="margin-top: 1.5rem;">
    <div class="card-header">Sách đang có sẵn ({{ $availableCopies->count() }})</div>
    <div class="table-wrap" style="border: 0; box-shadow: none;">
        <table class="table">
            <thead><tr><th>Mã vạch</th><th>Tên sách</th><th>Tác giả</th></tr></thead>
            <tbody>
            @forelse($availableCopies as $copy)
                <tr><td><code>{{ $copy->barcode }}</code></td><td>{{ $copy->book->title }}</td><td>{{ $copy->book->author }}</td></tr>
            @empty
                <tr><td colspan="3" style="text-align:center;">Không có sách sẵn để mượn.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
