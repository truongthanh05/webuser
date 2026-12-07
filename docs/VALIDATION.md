# Kiểm tra bản đăng nhập trực tiếp

Ngày 21/11/2026.

- PHPUnit: 21 tests / 412 assertions đạt, dùng SQLite :memory: và dữ liệu giả tách biệt. Bao gồm đúng/sai mật khẩu, SQL injection, account không cần bảng web, active/ban, guest đọc public, bảo vệ donate/giftcode, lịch sử đúng account, logout, CSRF, giới hạn đăng nhập và đổi password/thu hồi phiên.
- Kiểm tra ngrok/proxy: HTTPS qua loopback tạo đúng link ảnh/form/redirect HTTPS; CSS/JS dùng /build cùng origin và trả 200 với đúng Content-Type. Local HTTP vẫn hoạt động, client không qua proxy được tin cậy không thể giả HTTPS/host qua header. Link ngrok người dùng cung cấp đang trả ERR_NGROK_3200 (offline) lúc kiểm tra; chưa xác nhận lại giao diện qua tunnel đang online.
- portal:check-db đã kết nối thành công database game local và kiểm tra được cột account.
- Đã thử HTTP thật với tài khoản mẫu người dùng cung cấp: đọc diễn đàn/bài trước login, chuyển tới login khi mở giftcode, đăng nhập trực tiếp DB thành công, mở tài khoản/donate/giftcode, logout và khóa lại trang riêng. Không đổi mật khẩu hoặc sửa dữ liệu nhân vật thật. Một dòng lịch sử đăng nhập có thể được ghi nếu bảng lịch sử tồn tại.
- Không tạo user MySQL, không chạy Java API, không import/migrate và không sửa Config.properties hoặc source game.
- Giao diện kế thừa kết quả Chrome responsive của bản trước; thay đổi lần này tập trung backend login. Không thay background, icon hoặc bố cục.

Chạy test lại bằng php artisan test. scripts/check-login.mjs cho kiểm tra HTTP local tùy chọn; nhận credential qua stdin, không ghi/hiện credential. Không hardcode tài khoản thật vào test/source.

Chưa thử đổi mật khẩu thật, thanh toán, cấp giftcode, IIS, HTTPS/DNS/Tunnel production hoặc kiểm thử tải.
