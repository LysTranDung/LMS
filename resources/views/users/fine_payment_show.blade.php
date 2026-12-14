@extends('layoutmaster')

@section('title', 'Chi tiết phiếu thu phạt #' . $payment->id)

@section('page-title', 'Phiếu Thu Tiền Phạt #' . $payment->id)
@section('page-subtitle', 'Chi tiết các khoản phạt đã được phân bổ vào lần thu này.')

@section('header-actions')
    <a href="{{ route('users.show', $payment->user_id) }}" class="btn btn-editorial-outline">&larr; Hồ sơ độc giả</a>
@endsection

@section('content')
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">Thông tin thu phạt</div>
    <div class="card-body">
        <p><strong>Độc giả:</strong> {{ $payment->user->full_name }} ({{ $payment->user->student_code ?? 'Không có mã sinh viên' }})</p>
        <p><strong>Thời gian thu:</strong> {{ $payment->paid_at?->format('d/m/Y H:i') }}</p>
        <p><strong>Người thu:</strong> {{ $payment->paidBy->full_name ?? 'N/A' }}</p>
        <p><strong>Tổng đã thu:</strong> {{ number_format($payment->amount) }} VNĐ</p>
        <p class="mb-0"><strong>Nợ sau lần thu này:</strong> {{ number_format($payment->balance_after_payment ?? 0) }} VNĐ</p>
    </div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Khoản phạt</th>
                <th>Phiếu mượn</th>
                <th>Số tiền đã thu</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payment->allocations as $allocation)
                <tr>
                    <td>
                        @if($allocation->borrowDetail)
                            {{ $allocation->borrowDetail->bookCopy->book->title ?? 'Sách' }}
                            (<code>{{ $allocation->borrowDetail->bookCopy->barcode ?? 'N/A' }}</code>)
                        @else
                            {{ $allocation->description ?? 'Khoản phạt chưa gắn chi tiết' }}
                        @endif
                    </td>
                    <td>
                        @if($allocation->borrowDetail)
                            <a href="{{ route('borrows.show', $allocation->borrowDetail->borrow_record_id) }}">
                                #{{ $allocation->borrowDetail->borrow_record_id }}
                            </a>
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ number_format($allocation->amount) }} VNĐ</td>
                </tr>
            @empty
                <tr><td colspan="3" style="text-align: center;">Phiếu thu chưa có chi tiết phân bổ.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
