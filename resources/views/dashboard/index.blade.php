@extends('layoutmaster')

@section('title', 'Báo cáo thống kê — Lamplight')

@section('page-title', 'Báo Cáo & Thống Kê Thư Viện')
@section('page-subtitle', 'Tổng quan hoạt động lưu thông tài liệu và tình hình nợ phạt.')

@section('content')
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
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-secondary);">Phiếu mượn đang active</span>
            <h2 style="font-size: 2.2rem; margin: 0.3rem 0 0;">{{ $stats['active_loans'] ?? 0 }}</h2>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <span style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--danger);">Tổng nợ phạt tích lũy</span>
            <h2 style="font-size: 2.2rem; margin: 0.3rem 0 0; color: var(--danger);">{{ number_format($stats['total_unpaid_fines'] ?? 0) }}đ</h2>
        </div>
    </div>
</div>
@endsection