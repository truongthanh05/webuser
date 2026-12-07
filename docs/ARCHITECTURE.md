# Kiến trúc đăng nhập trực tiếp

Laravel 13 / Blade / Tailwind / JavaScript thuần. Toàn bộ thay đổi nằm trong nrovipxyz-web, không sửa source game hoặc Admin.

- Nội dung: PortalController → GuideRepository → content/guides → Blade. Khách đọc được không cần DB.
- Đăng nhập: AccountController → GameAccounts.authenticate → SELECT từ account WHERE username=? AND password=? AND ban=0.
- GameAccount ánh xạ trực tiếp bảng account, chỉ nạp các cột cần dùng và ẩn password khi serialize. Không tạo WebUser, không đăng ký hoặc hash lại mật khẩu legacy.
- Phiên Laravel lưu file, chứa ID account và dấu kiểm tra mật khẩu, không chứa password nguyên văn. Khi ban hoặc mật khẩu thay đổi, phiên cũ bị hủy.
- CheckGameAccount chạy trước middleware bảo vệ trang. Khách vẫn đọc được public pages khi DB tắt, kể cả cookie đăng nhập cũ.
- Tên nhân vật đọc từ player nếu có. Lịch sử đọc bảng web_* đã có, luôn lọc game_account_id. Thiếu bảng lịch sử thì hiển thị trống, không cản đăng nhập.
- LocalGameDatabase đọc cấu hình kết nối local có sẵn khi chưa đặt DB_USERNAME. Khi chuyển máy/VPS dùng .env của website.

Không còn Java gateway, API secret, yêu cầu hai user DB, web_users hay web_sessions trong luồng đăng nhập. Không có migration/import/schema setup. Code donate/giftcode vẫn chỉ có trang chờ, không có POST thanh toán hoặc cấp quà.
