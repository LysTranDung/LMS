@extends('layoutmaster')

@section('title', 'Báo cáo thống kê — Lamplight')

@section('page-title', 'Báo Cáo & Thống Kê Thư Viện')
@section('page-subtitle', 'Tổng quan hoạt động lưu thông tài liệu và tình hình nợ phạt.')

@section('header-actions')
    <a href="{{ route('dashboard.export', $period) }}" class="btn btn-editorial-outline">Tải báo cáo CSV</a>
@endsection

@section('content')
<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-body">
        <form action="{{ route('dashboard.index') }}" method="GET" style="display: flex; gap: 1rem; align-items: end; flex-wrap: wrap;">
            <div>
                <label class="form-label" for="from">Từ ngày</label>
                <input class="form-control" type="date" id="from" name="from" value="{{ $period['from'] }}">
            </div>
            <div>
                <label class="form-label" for="to">Đến ngày</label>
                <input class="form-control" type="date" id="to" name="to" value="{{ $period['to'] }}">
            </div>
            <button type="submit" class="btn btn-editorial">Lọc báo cáo</button>
            <a href="{{ route('dashboard.index') }}" class="btn btn-editorial-outline">Tháng này</a>
        </form>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-secondary);">Tổng số đầu sách</span>
            <h2 style="font-size: 2.2rem; margin: 0.3rem 0 0;">{{ $stats['total_books'] ?? 0 }}</h2>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-secondary);">Cuốn sách vật lý</span>
            <h2 style="font-size: 2.2rem; margin: 0.3rem 0 0;">{{ $stats['total_copies'] ?? 0 }}</h2>
            <p style="margin: 0.5rem 0 0; color: var(--ink-secondary);">Sẵn có: {{ $stats['available_copies'] ?? 0 }} · Đang mượn: {{ $stats['borrowed_copies'] ?? 0 }}</p>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-secondary);">Phiếu mượn đang active</span>
            <h2 style="font-size: 2.2rem; margin: 0.3rem 0 0;">{{ $stats['active_loans'] ?? 0 }}</h2>
            <p style="margin: 0.5rem 0 0; color: var(--danger);">Quá hạn: {{ $stats['overdue_loans'] ?? 0 }}</p>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--danger);">Tổng nợ phạt tích lũy</span>
            <h2 style="font-size: 2.2rem; margin: 0.3rem 0 0; color: var(--danger);">{{ number_format($stats['total_unpaid_fines'] ?? 0) }}đ</h2>
            <p style="margin: 0.5rem 0 0; color: var(--ink-secondary);">Đã thu: {{ number_format($stats['total_fine_collected'] ?? 0) }}đ</p>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-secondary);">Hoạt động hôm nay</span>
            <h2 style="font-size: 1.8rem; margin: 0.3rem 0 0;">{{ $stats['loans_today'] ?? 0 }} mượn</h2>
            <p style="margin: 0.5rem 0 0; color: var(--ink-secondary);">{{ $stats['returns_today'] ?? 0 }} lượt trả · Thu {{ number_format($stats['fines_collected_today'] ?? 0) }}đ phạt</p>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-secondary);">Độc giả</span>
            <h2 style="font-size: 2.2rem; margin: 0.3rem 0 0;">{{ $stats['total_readers'] ?? 0 }}</h2>
            <p style="margin: 0.5rem 0 0; color: var(--ink-secondary);">Mượn trong tháng: {{ $stats['loans_this_month'] ?? 0 }}</p>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-secondary);">Tình trạng vật lý</span>
            <h2 style="font-size: 1.5rem; margin: 0.3rem 0 0;">{{ $stats['maintenance_copies'] ?? 0 }} sửa chữa</h2>
            <p style="margin: 0.5rem 0 0; color: var(--danger);">{{ $stats['lost_copies'] ?? 0 }} cuốn bị mất</p>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">
        Hoạt động trong kỳ {{ \Carbon\Carbon::parse($period['from'])->format('d/m/Y') }}–{{ \Carbon\Carbon::parse($period['to'])->format('d/m/Y') }}
    </div>
    <div class="card-body" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
        <div><strong>{{ $stats['loans_in_period'] }}</strong><br><span style="color: var(--ink-secondary);">Lượt mượn</span></div>
        <div><strong>{{ $stats['returns_in_period'] }}</strong><br><span style="color: var(--ink-secondary);">Lượt trả</span></div>
        <div><strong>{{ number_format($stats['fines_collected_in_period']) }}đ</strong><br><span style="color: var(--ink-secondary);">Tiền phạt đã thu</span></div>
        <div><strong>{{ $stats['readers_created_in_period'] }}</strong><br><span style="color: var(--ink-secondary);">Độc giả mới</span></div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
    <div class="card">
        <div class="card-header">Phiếu mượn quá hạn</div>
        <div class="table-wrap" style="border: 0; box-shadow: none;">
            <table class="table">
                <thead><tr><th>Phiếu</th><th>Độc giả</th><th>Hạn trả</th></tr></thead>
                <tbody>
                @forelse($overdueRecords as $record)
                    <tr>
                        <td><a href="{{ route('borrows.show', $record->id) }}">#{{ $record->id }}</a></td>
                        <td>{{ $record->reader->full_name }}</td>
                        <td>{{ $record->due_date->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;">Không có phiếu quá hạn.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Khoản thu trong kỳ</div>
        <div class="table-wrap" style="border: 0; box-shadow: none;">
            <table class="table">
                <thead><tr><th>Thời gian</th><th>Độc giả</th><th>Số tiền</th></tr></thead>
                <tbody>
                @forelse($recentPayments as $payment)
                    <tr>
                        <td>{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                        <td><a href="{{ route('users.fine_payments.show', [$payment->user_id, $payment->id]) }}">{{ $payment->user->full_name }}</a></td>
                        <td>{{ number_format($payment->amount) }}đ</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align:center;">Chưa có khoản thu phạt.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-top: 1.5rem;">
    <div class="card">
        <div class="card-header">Xu hướng mượn – trả theo tháng</div>
        <div class="table-wrap" style="border: 0; box-shadow: none;">
            <table class="table">
                <thead><tr><th>Tháng</th><th>Lượt mượn</th><th>Lượt trả</th></tr></thead>
                <tbody>
                @forelse($monthlyActivity as $month)
                    <tr>
                        <td>{{ $month['month'] }}</td>
                        <td>{{ $month['loans'] }}</td>
                        <td>{{ $month['returns'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align: center;">Không có dữ liệu trong kỳ.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Đầu sách được mượn nhiều trong kỳ</div>
        <div class="table-wrap" style="border: 0; box-shadow: none;">
            <table class="table">
                <thead><tr><th>Đầu sách</th><th>Lượt mượn</th></tr></thead>
                <tbody>
                @forelse($popularBooks as $book)
                    <tr><td>{{ $book->title }}</td><td>{{ $book->loans }}</td></tr>
                @empty
                    <tr><td colspan="2" style="text-align: center;">Không có lượt mượn trong kỳ.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection