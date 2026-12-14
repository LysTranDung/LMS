@extends('layoutmaster')

@section('title', 'Lịch sử mượn — Lamplight')

@section('page-title', 'Lịch Sử Mượn Trả Cá Nhân')
@section('page-subtitle', 'Theo dõi danh sách các sách bạn đang mượn, ngày hẹn trả và lịch sử tiền phạt.')

@section('content')
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Mã phiếu</th>
                <th>Ngày mượn</th>
                <th>Hạn trả dự kiến</th>
                <th>Trạng thái phiếu</th>
                <th>Chi tiết các cuốn</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records ?? [] as $record)
                <tr>
                    <td>#{{ $record->id }}</td>
                    <td>{{ \Carbon\Carbon::parse($record->borrow_date)->format('d/m/Y') }}</td>
                    <td><strong>{{ \Carbon\Carbon::parse($record->due_date)->format('d/m/Y') }}</strong></td>
                    <td>
                        <span class="badge {{ in_array($record->status, ['borrowing', 'overdue']) ? 'text-bg-primary' : '' }}">
                            {{ match ($record->status) {
                                'borrowing' => 'Đang mượn',
                                'overdue' => 'Quá hạn',
                                default => 'Đã hoàn tất',
                            } }}
                        </span>
                    </td>
                    <td>
                        <ul style="margin: 0; padding-left: 1rem; font-size: 0.88rem;">
                            @foreach($record->details as $detail)
                                <li>
                                    {{ $detail->bookCopy->book->title ?? 'Sách' }} (<code>{{ $detail->bookCopy->barcode }}</code>)
                                    @if($detail->actual_return_date)
                                        — <small>Đã trả ngày {{ \Carbon\Carbon::parse($detail->actual_return_date)->format('d/m/Y') }}</small>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; padding: 2rem 0;">Bạn chưa có kịch bản mượn sách nào.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top: 1rem; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
    <span style="color: var(--ink-secondary);">Hiển thị {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} trong tổng số {{ $records->total() }} phiếu mượn</span>
    {{ $records->links() }}
</div>
@endsection