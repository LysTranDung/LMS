# LMS

![CI - Laravel](https://github.com/LysTranDung/LMS/actions/workflows/ci.yml/badge.svg)
![CD - Docker](https://github.com/LysTranDung/LMS/actions/workflows/cd.yml/badge.svg)

Ứng dụng quản lý thư viện được xây dựng bằng Laravel 12. Hướng dẫn dưới đây chạy ứng dụng bằng Docker Compose (PHP/Apache + MySQL).

## Yêu cầu

- Docker Desktop đã cài đặt và đang chạy (Windows/macOS), hoặc Docker Engine cùng Docker Compose plugin (Linux).
- PowerShell hoặc terminal tương đương.

## Chạy lần đầu

Mở terminal tại thư mục dự án:

```powershell
Copy-Item .env.docker.example .env.docker
```

Mở `.env.docker`, thay các mật khẩu mẫu ở `DB_PASSWORD`, `MYSQL_PASSWORD` và `MYSQL_ROOT_PASSWORD` bằng giá trị của bạn. `DB_PASSWORD` và `MYSQL_PASSWORD` phải giống nhau.

Build image và lấy khóa ứng dụng (lệnh `run` sẽ build image nếu chưa có):

```powershell
docker compose run --rm --no-deps app php artisan key:generate --show
```

Chép giá trị `base64:...` được in ra vào biến `APP_KEY` trong `.env.docker`, sau đó khởi động ứng dụng và tạo bảng:

```powershell
docker compose up -d
docker compose exec app php artisan migrate --force
```

Mở [http://localhost:8080](http://localhost:8080).

## Các lệnh thường dùng

```powershell
# Xem trạng thái và log
docker compose ps
docker compose logs -f app
docker compose logs -f db

# Chạy migration sau khi cập nhật mã nguồn
docker compose exec app php artisan migrate --force

# Build lại image và khởi động
docker compose up -d --build

# Dừng ứng dụng, vẫn giữ dữ liệu
docker compose down
```

MySQL được lưu trong named volume `lms_database`; file ứng dụng tải lên được lưu trong `lms_storage`. Lệnh `docker compose down` không xóa hai volume này. Muốn xóa cả dữ liệu, chạy `docker compose down -v` (không thể khôi phục dữ liệu sau khi xóa).

## Dữ liệu mẫu

Nếu cần dữ liệu demo trong môi trường phát triển, chạy:

```powershell
docker compose exec app php artisan db:seed --force
```

Seeder hiện tạo tài khoản `test@example.com` với mật khẩu `password`. Đây là thông tin mẫu; không sử dụng seeder hoặc tài khoản này trên môi trường thật.

## Lưu ý triển khai

- `.env.docker.example` chỉ dành cho chạy thử cục bộ. Đặt `APP_DEBUG=false`, dùng mật khẩu mạnh và giữ riêng `APP_KEY`/thông tin đăng nhập khi triển khai thật.
- Không commit `.env.docker`.
- Dịch vụ MySQL chỉ nằm trong mạng nội bộ Docker, không mở cổng database ra máy host.

## CI/CD trên GitHub Actions

Dự án có hai workflow:

- `.github/workflows/ci.yml`: chạy lint PHP, build frontend, kiểm thử Laravel và build Docker image khi push hoặc tạo Pull Request vào `main`.
- `.github/workflows/cd.yml`: sau khi CI trên `main` thành công hoặc khi chạy thủ công, build và đẩy image Docker tới GitHub Container Registry (`ghcr.io`).

Để triển khai tự động qua SSH, bật repository variable `ENABLE_SSH_DEPLOY=true` và khai báo các Secrets:

- `SERVER_HOST`
- `SERVER_USER`
- `SERVER_SSH_KEY`
- `SERVER_SSH_PORT` (không bắt buộc, mặc định `22`)
- `SERVER_APP_PATH`
- `LMS_IMAGE` (ví dụ `ghcr.io/lystrandung/lms:latest`)

Trong GitHub repository, mở **Settings > Branches**, thêm rule bảo vệ `main`, bật **Require a pull request before merging** và **Require status checks to pass before merging**, chọn trạng thái `Test Laravel application`.

## Báo cáo và API

Trang **Báo cáo & Thống kê** mặc định thống kê hoạt động từ đầu tháng đến hôm nay. Có thể chọn ngày bắt đầu/kết thúc để xem lượt mượn, lượt trả, tiền phạt đã thu, độc giả mới, xu hướng theo tháng và đầu sách được mượn nhiều trong kỳ; nút **Tải báo cáo CSV** xuất các chỉ số và bảng phân tích theo khoảng ngày đã chọn.

Các endpoint danh sách lịch sử mượn cá nhân, thể loại và phiếu quá hạn trả metadata phân trang của Laravel. Có thể dùng tham số `page` để chuyển trang; mặc định mỗi trang có 15 bản ghi.
