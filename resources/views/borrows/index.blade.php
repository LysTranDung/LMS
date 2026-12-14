@extends('layoutmaster')

@section('title', 'Quầy mượn trả — Lamplight')

@section('page-title', 'Quầy Xử Lý Mượn & Trả Sách')
@section('page-subtitle', 'Thực hiện cấp phát phiếu mượn bằng mã vạch và xử lý nhận trả sách tích hợp tính tiền phạt.')

@section('content')
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
    <a href="{{ route('borrows.checkout') }}" class="card" style="text-decoration: none;">
        <div class="card-body">
            <span class="badge text-bg-primary">Check-out</span>
            <h2 style="font-size: 1.35rem; margin-top: 0.75rem;">Lập phiếu mượn</h2>
            <p style="color: var(--ink-secondary); margin-bottom: 0;">Chọn độc giả, kiểm tra điều kiện và quét sách.</p>
        </div>
    </a>
    <a href="{{ route('borrows.returns') }}" class="card" style="text-decoration: none;">
        <div class="card-body">
            <span class="badge" style="border: 1px solid var(--brass); color: var(--brass);">Lịch sử</span>
            <h2 style="font-size: 1.35rem; margin-top: 0.75rem;">Các lượt trả sách</h2>
            <p style="color: var(--ink-secondary); margin-bottom: 0;">Tìm theo ngày hoặc sinh viên, xem chi tiết phạt.</p>
        </div>
    </a>
    <a href="{{ route('borrows.checkin') }}" class="card" style="text-decoration: none;">
        <div class="card-body">
            <span class="badge" style="border: 1px solid var(--danger); color: var(--danger);">Check-in</span>
            <h2 style="font-size: 1.35rem; margin-top: 0.75rem;">Xử lý trả sách</h2>
            <p style="color: var(--ink-secondary); margin-bottom: 0;">Đánh giá tình trạng, tính phạt và ghi nhận nợ.</p>
        </div>
    </a>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
    <div class="card">
        <div class="card-header">Phiếu đang mượn / quá hạn</div>
        <div class="table-wrap" style="border: 0; box-shadow: none;">
            <table class="table">
                <thead><tr><th>Phiếu</th><th>Độc giả</th><th>Hạn trả</th><th>Trạng thái</th></tr></thead>
                <tbody>
                @forelse($activeRecords as $record)
                    <tr>
                        <td><a href="{{ route('borrows.show', $record->id) }}">#{{ $record->id }}</a></td>
                        <td>{{ $record->reader->full_name }}</td>
                        <td>{{ $record->due_date->format('d/m/Y') }}</td>
                        <td>
                            <span class="badge {{ $record->due_date->isPast() ? 'text-bg-warning' : '' }}">
                                {{ $record->due_date->isPast() ? 'Quá hạn' : $record->status }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;">Không có phiếu đang lưu thông.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding: 0 1rem 1rem;">{{ $activeRecords->appends(request()->except('loans_page'))->links() }}</div>
    </div>
    <div class="card">
        <div class="card-header">Lượt trả gần đây</div>
        <div class="table-wrap" style="border: 0; box-shadow: none;">
            <table class="table">
                <thead><tr><th>Sách</th><th>Độc giả</th><th>Ngày trả</th><th>Phạt</th></tr></thead>
                <tbody>
                @forelse($recentReturns as $detail)
                    <tr>
                        <td><code>{{ $detail->bookCopy->barcode }}</code></td>
                        <td>{{ $detail->borrowRecord->reader->full_name }}</td>
                        <td>{{ $detail->actual_return_date->format('d/m/Y H:i') }}</td>
                        <td>{{ number_format($detail->fine_amount) }}đ</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;">Chưa có lượt trả sách.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding: 0 1rem 1rem;">{{ $recentReturns->appends(request()->except('returns_page'))->links() }}</div>
    </div>
</div>
@endsection