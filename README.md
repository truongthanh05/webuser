# NROVIPXYZ — Website người chơi

Web User dùng Laravel 13, PHP 8.4, Blade và Vite. Chạy riêng tại **http://127.0.0.1:8792**; Web Admin vẫn ở 8790.

- Hướng dẫn cài local: [docs/LOCAL_AUTH_SETUP.md](docs/LOCAL_AUTH_SETUP.md).
- Hướng dẫn triển khai lần đầu Windows Server/IIS/Cloudflare và cập nhật thủ công: [docs/DEPLOY_WINDOWS_VPS.md](docs/DEPLOY_WINDOWS_VPS.md).
- Mẫu cấu hình local: [.env.example](.env.example); production: [.env.production.example](.env.production.example).
- Local dùng `run-local.bat`; VPS thử với PHP tại C:\PHP dùng `run.bat`. Chuẩn bị dependencies, build và .env trước; launcher không tự tạo .env hay đổi APP_KEY.

Người chưa đăng nhập vẫn đọc diễn đàn, cẩm nang và FAQ. Đăng nhập so sánh trực tiếp tài khoản game trong b.account; không đăng ký tài khoản web riêng. Donate/giftcode vẫn giữ nguyên nghiệp vụ hiện có.

Tải PC/APK/iOS lấy URL và cờ ENABLED từ .env. Mặc định chưa bật tải. Khi bật, nút trỏ trực tiếp tới GitHub Releases, không cần đăng nhập và không chuyển file qua VPS. Liên hệ chỉ còn Zalo và Telegram.

## Bật tải iOS (.ipa)

1. Đưa `NROVIPXYZ-iOS.ipa` vào **Assets** của bản Release mới nhất trên repository public `truongthanh05/nrovipxyz-downloads`, cùng nơi đang đặt APK/PC. Giữ đúng tên file và xuất bản Release. Nếu tạo một Release mới, đưa cả APK/PC vào bản mới để các URL `latest/download` hiện có vẫn hoạt động.
2. Cập nhật code web rồi thêm vào `.env` đang dùng trên VPS:

```dotenv
DOWNLOAD_IOS_ENABLED=true
DOWNLOAD_IOS_URL=https://github.com/truongthanh05/nrovipxyz-downloads/releases/latest/download/NROVIPXYZ-iOS.ipa
```

3. Trong thư mục `nrovipxyz-web`, chạy `php artisan config:clear` rồi tải lại trang. Nếu quy trình VPS dùng cache cấu hình, chạy lại `php artisan config:cache`.

Nút **iOS · Tải IPA** xuất hiện ở trang chủ và Tải game. Có thể điền thêm `DOWNLOAD_IOS_VERSION`, `DOWNLOAD_IOS_UPDATED_AT`, `DOWNLOAD_IOS_SHA256` như APK/PC; không bắt buộc để bật nút. Đây là liên kết tải file IPA; cài/chạy trên iPhone còn phụ thuộc chữ ký và phương thức phân phối của bản IPA, không tự cài chỉ bằng việc tải file. Xem [quy trình ký ứng dụng của Apple](https://support.apple.com/guide/security/sec7c917bf14/web).

Không chạy migration, seed hoặc import SQL. Không đổi cấu trúc/dữ liệu game khi cài website. Giữ .env và APP_KEY qua mọi lần cập nhật, không đưa thông tin bí mật hoặc dữ liệu thật lên GitHub.

Kiểm tra với dữ liệu giả SQLite trong bộ nhớ:

```powershell
php artisan test
npm.cmd run build
```

Nội dung cẩm nang, hình ảnh, giao diện và nghiệp vụ donate/giftcode giữ nguyên ngoài phần liên hệ/trạng thái tải được yêu cầu. Chưa triển khai production.
