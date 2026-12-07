# Chạy local và đăng nhập tài khoản game

Dùng PHP 8.4 với pdo_mysql, Composer và Node.js 22+.

1. Nếu đã có .env, giữ nguyên file và APP_KEY. Chỉ khi cài mới, sao chép .env.example thành .env.
2. Chạy `composer install`.
3. Chỉ khi cài mới và APP_KEY trống: chạy `php artisan key:generate` đúng một lần.
4. Chạy `npm.cmd ci --no-audit --no-fund`, sau đó `npm.cmd run build`.
5. Đặt APP_URL=http://127.0.0.1:8792, APP_ENV=local, SESSION_SECURE_COOKIE=false trong cấu hình local. Chạy `php artisan config:clear` sau khi sửa .env.
6. Bật MariaDB chứa b, mở run-local.bat rồi vào http://127.0.0.1:8792.

Khi APP_ENV=local và DB_USERNAME để trống, web chỉ đọc cấu hình kết nối loopback tới b từ ../SRC_NRO/Config.properties hoặc ../NRONG_source/SRC_NRO/Config.properties tùy vị trí source. Không sửa file game hoặc sao chép mật khẩu vào source. Với production phải điền kết nối DB hiện có trong .env; không dùng fallback local.

```dotenv
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=b
DB_USERNAME="ten_ket_noi_DB_hien_co"
DB_PASSWORD="mat_khau_ket_noi_DB_hien_co"
SESSION_DRIVER=file
```

Đây là kết nối MariaDB của ứng dụng; người chơi vẫn dùng username/password trong b.account. Không bắt buộc tạo user DB mới, tài khoản web riêng hoặc API Java. Lệnh `php artisan portal:check-db` chỉ kiểm tra kết nối/cột account, không migrate/import.

Khách đọc mọi hướng dẫn. Donate/giftcode/lịch sử cần đăng nhập. Không thay đổi quy tắc đăng nhập, đổi mật khẩu hoặc nghiệp vụ game trong đợt cập nhật cấu hình này.

Nếu thử ngrok: `ngrok http 8792`. Proxy mặc định chỉ tin loopback; CSS/JS dùng cùng origin. Production dùng cấu hình Secure cookie và tên miền HTTPS trong [DEPLOY_WINDOWS_VPS.md](DEPLOY_WINDOWS_VPS.md).
