@extends('layoutmaster')

@section('title', 'Chi tiết phiếu mượn #' . $record->id)

@section('page-title', 'Chi Tiết Phiếu Mượn #' . $record->id)
@section('page-subtitle', 'Thông tin độc giả mượn, thủ thư duyệt và danh sách từng cuốn sách vật lý.')

@section('header-actions')
    <a href="{{ url('/borrows') }}" class="btn btn-editorial-outline">&larr; Quay lại quầy</a>
@endsection

@section('content')
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">Thông tin phiếu mượn</div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div>
                <p><strong>Độc giả:</strong> {{ $record->reader->full_name }} ({{ $record->reader->student_code }})</p>
                <p><strong>Thủ thư lập phiếu:</strong> {{ $record->librarian->full_name ?? 'N/A' }}</p>
            </div>
            <div>
                <p><strong>Ngày mượn:</strong> {{ \Carbon\Carbon::parse($record->borrow_date)->format('d/m/Y H:i') }}</p>
                <p><strong>Hạn trả:</strong> {{ \Carbon\Carbon::parse($record->due_date)->format('d/m/Y') }}</p>
            </div>
        </div>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Mã vạch</th>
                <th>Tên sách</th>
                <th>Ngày trả thực tế</th>
                <th>Tình trạng khi trả</th>
                <th>Tiền phạt</th>
                <th>Đã thu</th>
                <th>Còn nợ</th>
            </tr>
        </thead>
        <tbody>
            @foreach($record->details as $detail)
                <tr>
                    <td><code>{{ $detail->bookCopy->barcode }}</code></td>
                    <td>{{ $detail->bookCopy->book->title ?? 'N/A' }}</td>
                    <td>{{ $detail->actual_return_date ? \Carbon\Carbon::parse($detail->actual_return_date)->format('d/m/Y H:i') : 'Chưa trả' }}</td>
                    <td><span class="badge">{{ $detail->condition_on_return ?? 'Đang mượn' }}</span></td>
                    <td><strong style="color: var(--danger);">{{ number_format($detail->fine_amount ?? 0) }} VNĐ</strong></td>
                    <td>{{ number_format($detail->paid_fine_amount) }} VNĐ</td>
                    <td>
                        @if((float) $detail->outstanding_fine_amount > 0)
                            <strong style="color: var(--danger);">{{ number_format($detail->outstanding_fine_amount) }} VNĐ</strong>
                        @else
                            {{ number_format(0) }} VNĐ
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection