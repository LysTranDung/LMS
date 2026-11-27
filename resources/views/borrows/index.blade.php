@extends('layoutmaster')

@section('title', 'Quầy mượn trả — Lamplight')

@section('page-title', 'Quầy Xử Lý Mượn & Trả Sách')
@section('page-subtitle', 'Thực hiện cấp phát phiếu mượn bằng mã vạch và xử lý nhận trả sách tích hợp tính tiền phạt.')

@section('content')
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- KHUNG LẬP PHIẾU MƯỢN (CHECK-OUT) -->
    <div class="card">
        <div class="card-header">1. Lập Phiếu Mượn Sách (Check-out)</div>
        <div class="card-body">
            <form action="{{ route('borrows.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="student_code">Mã sinh viên (student_code) (*)</label>
                    <input type="text" id="student_code" name="student_code" class="form-control" placeholder="VD: SV68001" required>
                    <span class="form-text">Hệ thống sẽ tự động chặn nếu độc giả đang nợ phạt hoặc thẻ hết hạn.</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Quét mã vạch các cuốn sách (barcodes) (*)</label>
                    <input type="text" name="barcodes[]" class="form-control" placeholder="Mã vạch cuốn 1 (VD: BAR100101)" required style="margin-bottom: 0.5rem;">
                    <input type="text" name="barcodes[]" class="form-control" placeholder="Mã vạch cuốn 2 (Tùy chọn)" style="margin-bottom: 0.5rem;">
                    <input type="text" name="barcodes[]" class="form-control" placeholder="Mã vạch cuốn 3 (Tùy chọn)">
                    <span class="form-text">Thời hạn mượn mặc định 14 ngày kể từ hôm nay.</span>
                </div>

                <button type="submit" class="btn btn-editorial" style="width: 100%; margin-top: 1rem;">Xác nhận lập phiếu mượn</button>
            </form>
        </div>
    </div>

    <!-- KHUNG TRẢ SÁCH & PHẠT (CHECK-IN) -->
    <div class="card">
        <div class="card-header">2. Xử Lý Trả Sách & Tính Phạt (Check-in)</div>
        <div class="card-body">
            <form action="{{ route('borrows.return') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label" for="return_barcode">Quét mã vạch cuốn sách trả (*)</label>
                    <input type="text" id="return_barcode" name="barcode" class="form-control" placeholder="VD: BAR100101" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="condition_on_return">Đánh giá tình trạng sách khi nhận lại (*)</label>
                    <select id="condition_on_return" name="condition_on_return" class="form-select" required>
                        <option value="intact">Nguyên vẹn (Không phạt hư hỏng)</option>
                        <option value="slightly_damaged">Hỏng nhẹ (Phạt 20% giá gốc sách)</option>
                        <option value="severely_damaged">Hỏng nặng (Phạt 50% giá gốc sách)</option>
                        <option value="lost">Làm mất sách (Phạt 100% giá gốc sách)</option>
                    </select>
                    <span class="form-text">Trễ hạn tự động cộng dồn 5.000 VNĐ/ngày trễ.</span>
                </div>

                <button type="submit" class="btn btn-editorial" style="width: 100%; margin-top: 1rem; border-color: var(--danger); background: var(--danger);">Hoàn tất trả sách & tính phạt</button>
            </form>
        </div>
    </div>
</div>
@endsection