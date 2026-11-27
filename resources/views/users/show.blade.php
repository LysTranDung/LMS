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
                        <button type="submit" class="btn btn-editorial" style="width: 100%;">Thu tiền phạt (Clear nợ)</button>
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
                                            <td>{{ $payment->paid_at?->format('d/m/Y H:i') }}</td>
                                            <td>{{ number_format($payment->amount) }} VNĐ</td>
                                            <td>{{ $payment->paidBy->full_name ?? 'N/A' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" style="text-align: center;">Chưa có thanh toán nào.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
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
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($user->borrowRecords ?? [] as $record)
                                <tr>
                                    <td><a href="{{ url('/borrows/' . $record->id) }}">#{{ $record->id }}</a></td>
                                    <td>{{ $record->borrow_date }}</td>
                                    <td>{{ $record->due_date }}</td>
                                    <td><span class="badge">{{ $record->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" style="text-align: center;">Chưa có lịch sử mượn.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection