@extends('layoutmaster')

@section('title', 'Trả sách — Lamplight')
@section('page-title', 'Xử Lý Trả Sách')
@section('page-subtitle', 'Check-in từng cuốn, đánh giá tình trạng và ghi nhận tiền phạt nếu phát sinh.')

@section('header-actions')
    <a href="{{ route('borrows.index') }}" class="btn btn-editorial-outline">&larr; Quầy mượn trả</a>
@endsection

@section('content')
<div class="card" style="max-width: 760px;">
    <div class="card-header">Thông tin cuốn sách trả</div>
    <div class="card-body">
        <form action="{{ route('borrows.return') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label" for="return_barcode">Mã vạch cuốn trả (*)</label>
                <input type="text" id="return_barcode" name="barcode" class="form-control"
                       list="borrowed-barcodes" value="{{ old('barcode') }}" placeholder="Quét hoặc chọn mã vạch" required>
                <datalist id="borrowed-barcodes">
                    @foreach($borrowedDetails as $detail)
                        <option value="{{ $detail->bookCopy->barcode }}">{{ $detail->bookCopy->book->title }} - {{ $detail->borrowRecord->reader->full_name }}</option>
                    @endforeach
                </datalist>
            </div>

            <div class="form-group">
                <label class="form-label" for="condition_on_return">Tình trạng khi nhận lại (*)</label>
                <select id="condition_on_return" name="condition_on_return" class="form-select" required>
                    <option value="intact" {{ old('condition_on_return') === 'intact' ? 'selected' : '' }}>Nguyên vẹn — không phạt hư hỏng</option>
                    <option value="slightly_damaged" {{ old('condition_on_return') === 'slightly_damaged' ? 'selected' : '' }}>Hỏng nhẹ — phạt 20% giá gốc</option>
                    <option value="severely_damaged" {{ old('condition_on_return') === 'severely_damaged' ? 'selected' : '' }}>Hỏng nặng — phạt 50% giá gốc</option>
                    <option value="lost" {{ old('condition_on_return') === 'lost' ? 'selected' : '' }}>Làm mất — phạt 100% giá gốc</option>
                </select>
                <span class="form-text">Tiền phạt trễ hạn được tính {{ number_format(config('library.late_fee_per_day')) }} VNĐ/ngày cộng với phạt hư hỏng.</span>
            </div>

            <button type="submit" class="btn" style="width: 100%; border-color: var(--danger); background: var(--danger); color: #fff;">Hoàn tất trả sách & ghi nhận nợ phạt</button>
        </form>
    </div>
</div>
<div style="margin-top: 1rem;">{{ $borrowedDetails->links() }}</div>

<div class="card" style="margin-top: 1.5rem;">
    <div class="card-header">Sách đang chờ trả ({{ $borrowedDetails->count() }})</div>
    <div class="table-wrap" style="border: 0; box-shadow: none;">
        <table class="table">
            <thead><tr><th>Phiếu</th><th>Mã vạch</th><th>Sách</th><th>Độc giả</th><th>Hạn trả</th></tr></thead>
            <tbody>
            @forelse($borrowedDetails as $detail)
                <tr>
                    <td><a href="{{ route('borrows.show', $detail->borrow_record_id) }}">#{{ $detail->borrow_record_id }}</a></td>
                    <td><code>{{ $detail->bookCopy->barcode }}</code></td>
                    <td>{{ $detail->bookCopy->book->title }}</td>
                    <td>{{ $detail->borrowRecord->reader->full_name }}</td>
                    <td>{{ $detail->borrowRecord->due_date->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;">Không có sách đang chờ trả.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
