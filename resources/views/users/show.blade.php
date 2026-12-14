@extends('layoutmaster')

@section('title', 'Hồ sơ người dùng — Lamplight')

@section('page-title', 'Hồ Sơ Độc Giả: ' . $user->full_name)
@section('page-subtitle', 'Quản lý hạn thẻ thư viện, xử lý thanh toán nợ phạt và xem lịch sử mượn trả.')

@section('header-actions')
    <a href="{{ url('/users') }}" class="btn btn-editorial-outline">&larr; Danh sách độc giả</a>
@endsection

@section('content')
<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem;">
    <div>
        <div class="card" style="margin-bottom: 1.5rem;">
            <div class="card-header">Thông tin thẻ thư viện</div>
            <div class="card-body">
                <p><strong>Mã SV:</strong> <code>{{ $user->student_code ?? 'N/A' }}</code></p>
                <p><strong>Email:</strong> {{ $user->email }}</p>
                <p><strong>Trạng thái:</strong> <span class="badge text-bg-primary">{{ $user->status }}</span></p>
                <p><strong>Hạn thẻ:</strong> {{ $user->card_expiration_date ?? 'N/A' }}</p>
                <p><strong>Nợ phạt hiện tại:</strong> <strong style="color: var(--danger); font-size: 1.1rem;">{{ number_format($user->unpaid_fine) }} VNĐ</strong></p>

                <!-- Nút Thu Tiền Phạt -->
                @if($user->unpaid_fine > 0)
                    <form action="{{ route('web.users.pay_fine', $user->id) }}" method="POST" style="margin-top: 1rem;">
                        @csrf
                        <div class="form-group">
                            <label class="form-label" for="fine_amount">Số tiền thu (VNĐ)</label>
                            <input type="number" id="fine_amount" name="amount" class="form-control"
                                   min="0.01" max="{{ $user->unpaid_fine }}" step="0.01"
                                   placeholder="{{ number_format($user->unpaid_fine, 0, '.', '') }}">
                            <span class="form-text">Để trống để thu toàn bộ nợ {{ number_format($user->unpaid_fine) }} VNĐ.</span>
                        </div>
                        <button type="submit" class="btn btn-editorial" style="width: 100%;">Ghi nhận thu tiền phạt</button>
                    </form>
                @endif

                <!-- Nút Gia Hạn Thẻ -->
                <form action="{{ route('web.users.renew_card', $user->id) }}" method="POST" style="margin-top: 0.5rem;">
                    @csrf
                    <button type="submit" class="btn btn-editorial-outline" style="width: 100%;">Gia hạn thẻ (+1 năm)</button>
                </form>
            </div>
            <div class="card">
                <div class="card-header">Lịch sử thanh toán tiền phạt</div>
                <div class="card-body" style="padding: 0;">
                    @if(!$finePaymentsAvailable)
                        <p class="card-body" style="margin: 0;">Lịch sử chưa khả dụng; cần áp dụng migration cơ sở dữ liệu.</p>
                    @else
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Ngày thanh toán</th><th>Số tiền</th><th>Thu bởi</th></tr></thead>
                                <tbody>
                                    @forelse($finePayments as $payment)
                                        <tr>
                                            <td><a href="{{ route('users.fine_payments.show', [$user->id, $payment->id]) }}">{{ $payment->paid_at?->format('d/m/Y H:i') }}</a></td>
                                            <td>{{ number_format($payment->amount) }} VNĐ</td>
                                            <td>{{ $payment->paidBy->full_name ?? 'N/A' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" style="text-align: center;">Chưa có thanh toán nào.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($finePaymentsAvailable)
                            <div style="padding: 0 1rem 1rem;">{{ $finePayments->withQueryString()->links() }}</div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card-header">Lịch sử phiếu mượn của độc giả</div>
            <div class="card-body" style="padding: 0;">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mã phiếu</th>
                                <th>Ngày mượn</th>
                                <th>Hạn trả</th>
                                <th>Trạng thái</th>
                                <th>Chi tiết mượn / trả</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($user->borrowRecords ?? [] as $record)
                                <tr>
                                    <td><a href="{{ url('/borrows/' . $record->id) }}">#{{ $record->id }}</a></td>
                                    <td>{{ $record->borrow_date }}</td>
                                    <td>{{ $record->due_date }}</td>
                                    <td><span class="badge">{{ $record->status }}</span></td>
                                    <td>
                                        @foreach($record->details as $detail)
                                            <div style="margin-bottom: 0.35rem;">
                                                {{ $detail->bookCopy->book->title ?? 'Sách' }}
                                                (<code>{{ $detail->bookCopy->barcode }}</code>)
                                                @if($detail->actual_return_date)
                                                    — Trả {{ $detail->actual_return_date->format('d/m/Y H:i') }},
                                                    {{ match ($detail->condition_on_return) {
                                                        'intact' => 'nguyên vẹn',
                                                        'slightly_damaged' => 'hỏng nhẹ',
                                                        'severely_damaged' => 'hỏng nặng',
                                                        'lost' => 'mất sách',
                                                        default => $detail->condition_on_return,
                                                    } }}
                                                    — phạt {{ number_format($detail->fine_amount) }} VNĐ
                                                @else
                                                    — đang mượn
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align: center;">Chưa có lịch sử mượn.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection