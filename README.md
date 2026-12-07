# NROVIPXYZ — Website người chơi

Web User dùng Laravel 13, PHP 8.4, Blade và Vite. Chạy riêng tại **http://127.0.0.1:8792**; Web Admin vẫn ở 8790.

- Hướng dẫn cài local: [docs/LOCAL_AUTH_SETUP.md](docs/LOCAL_AUTH_SETUP.md).
- Hướng dẫn triển khai lần đầu Windows Server/IIS/Cloudflare và cập nhật thủ công: [docs/DEPLOY_WINDOWS_VPS.md](docs/DEPLOY_WINDOWS_VPS.md).
- Mẫu cấu hình local: [.env.example](.env.example); production: [.env.production.example](.env.production.example).
- Local dùng `run-local.bat`; VPS thử với PHP tại C:\PHP dùng `run.bat`. Chuẩn bị dependencies, build và .env trước; launcher không tự tạo .env hay đổi APP_KEY.

Người chưa đăng nhập vẫn đọc diễn đàn, cẩm nang và FAQ. Đăng nhập so sánh trực tiếp tài khoản game trong b.account; không đăng ký tài khoản web riêng. Donate/giftcode vẫn giữ nguyên nghiệp vụ hiện có.

Tải PC/APK lấy URL và cờ ENABLED từ .env. Mặc định đang cập nhật; iOS chưa hỗ trợ. Khi bật, nút trỏ trực tiếp tới GitHub Releases, không cần đăng nhập và không chuyển file qua VPS. Liên hệ chỉ còn Zalo và Telegram.

Không chạy migration, seed hoặc import SQL. Không đổi cấu trúc/dữ liệu game khi cài website. Giữ .env và APP_KEY qua mọi lần cập nhật, không đưa thông tin bí mật hoặc dữ liệu thật lên GitHub.

Kiểm tra với dữ liệu giả SQLite trong bộ nhớ:

```powershell
php artisan test
npm.cmd run build
```

Nội dung cẩm nang, hình ảnh, giao diện và nghiệp vụ donate/giftcode giữ nguyên ngoài phần liên hệ/trạng thái tải được yêu cầu. Chưa triển khai production.
