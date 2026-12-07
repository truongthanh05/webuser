# Database game b

Website dùng database b hiện có. Schema tham chiếu 60 bảng, trong đó 19 web_*, nằm trong content/schema-reference.json chỉ gồm cấu trúc, không dữ liệu thật. Không tạo lại bảng hoặc user DB.

## Đang dùng

| Bảng | Công dụng |
|---|---|
| account | So sánh username/password, kiểm tra ban; ID account là ID đăng nhập web |
| player | Tên/hình nhân vật nếu có, nối bằng account_id |
| web_login_attempts | Lịch sử đăng nhập, tùy chọn; thiếu bảng/quyền ghi không chặn login |
| web_audit_logs | Ghi sự kiện đổi mật khẩu nếu bảng có sẵn |
| web_orders | Chỉ đọc lịch sử donate đúng game_account_id |
| web_giftcode_redemptions | Chỉ đọc lịch sử giftcode đúng game_account_id, chỉ hiện mã đã che |

web_users/web_sessions không cần cho đăng nhập hiện tại. Phiên lưu file. Đăng nhập chỉ đọc account, không tạo account, không cập nhật last_time_login/logout, không kick nhân vật và không ghi túi đồ/tiền.

Đổi mật khẩu cập nhật riêng account.password sau khi kiểm tra mật khẩu cũ và trạng thái offline; không đổi thuật toán lưu. Các kiểm thử thay password chỉ chạy trên SQLite tổng hợp, không tài khoản thật.

## Các bảng để dành cho phần sau

web_products, web_product_rewards, web_order_items, web_order_rewards, web_payment_methods, web_payment_attempts, web_payment_events, web_bank_transactions, web_payment_matches, web_refunds, web_reward_deliveries, web_delivery_attempts và web_game_delivery_receipts được giữ nguyên, chưa có luồng mua/cấp quà. Các bảng game không liên quan không bị sửa.

php artisan portal:check-db chỉ đọc metadata account để kiểm tra kết nối. Không import dump hoặc chạy migration để đăng nhập.
