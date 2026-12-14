@extends('layoutmaster')

@section('title', 'Lịch sử lượt trả — Lamplight')
@section('page-title', 'Lịch Sử Trả Sách')
@section('page-subtitle', 'Tra cứu từng lượt trả theo ngày và độc giả, gồm tình trạng sách và tiền phạt phát sinh.')

@section('header-actions')
    <a href="{{ route('borrows.index') }}" class="btn btn-editorial-outline">&larr; Quầy mượn trả</a>
@endsection

@section('content')
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-body">
        <form action="{{ route('borrows.returns') }}" method="GET" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 1rem; align-items: end;">
            <div>
                <label class="form-label" for="student">Mã sinh viên hoặc tên độc giả</label>
                <input type="text" id="student" name="student" class="form-control"
                       value="{{ request('student') }}" placeholder="VD: SV68001 hoặc Nguyễn Văn A">
            </div>
            <div>
                <label class="form-label" for="date">Ngày trả</label>
                <input type="date" id="date" name="date" class="form-control" value="{{ request('date') }}">
            </div>
            <button type="submit" class="btn btn-editorial">Tìm kiếm</button>
        </form>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Ngày trả</th>
                <th>Phiếu mượn</th>
                <th>Độc giả</th>
                <th>Mã vạch</th>
                <th>Sách</th>
                <th>Tình trạng</th>
                <th>Tiền phạt</th>
                <th>Đã thu / Còn nợ</th>
            </tr>
        </thead>
        <tbody>
            @forelse($returns as $detail)
                <tr>
                    <td>{{ $detail->actual_return_date->format('d/m/Y H:i') }}</td>
                    <td><a href="{{ route('borrows.show', $detail->borrow_record_id) }}">#{{ $detail->borrow_record_id }}</a></td>
                    <td>
                        {{ $detail->borrowRecord->reader->full_name }}
                        <br><code>{{ $detail->borrowRecord->reader->student_code }}</code>
                    </td>
                    <td><code>{{ $detail->bookCopy->barcode }}</code></td>
                    <td>{{ $detail->bookCopy->book->title }}</td>
                    <td>
                        {{ match ($detail->condition_on_return) {
                            'intact' => 'Nguyên vẹn',
                            'slightly_damaged' => 'Hỏng nhẹ',
                            'severely_damaged' => 'Hỏng nặng',
                            'lost' => 'Mất sách',
                            default => $detail->condition_on_return,
                        } }}
                    </td>
                    <td><strong style="color: var(--danger);">{{ number_format($detail->fine_amount) }} VNĐ</strong></td>
                    <td>
                        {{ number_format($detail->paid_fine_amount) }} /
                        {{ number_format($detail->outstanding_fine_amount) }} VNĐ
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align: center; padding: 2rem;">Không có lượt trả phù hợp.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top: 1rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
    <span style="color: var(--ink-secondary);">Hiển thị {{ $returns->firstItem() ?? 0 }}–{{ $returns->lastItem() ?? 0 }} trong tổng số {{ $returns->total() }} lượt trả</span>
    {{ $returns->links() }}
</div>
@endsection
