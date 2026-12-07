# Bảo vệ đăng nhập cơ bản

Kiểm tra trực tiếp account.username/password bằng truy vấn có tham số, tương thích source game hiện tại. Không dùng Java API, không đổi sang hash khác và không lưu mật khẩu vào session, HTML, log hoặc tài khoản web riêng. Model ẩn trường password khi serialize.

Đăng nhập đúng thì regenerate session ID, logout dùng POST+CSRF. Session file chứa ID account và HMAC kiểm tra password gắn với APP_KEY. Ban hoặc password thay đổi thì phiên cũ không còn hợp lệ. Không lấy is_admin game để mở quyền quản trị web.

Đăng nhập có giới hạn số lần thử. Giữ CSRF, validation và escape HTML. Lịch sử luôn WHERE game_account_id của phiên hiện tại, không nhận ID chủ sở hữu từ trình duyệt.

Guest đọc cẩm nang không truy vấn database. Khi DB lỗi, một cookie cũ không làm hỏng các trang công khai. Bảng lịch sử không phải điều kiện bắt buộc để login.

Đổi mật khẩu yêu cầu mật khẩu cũ và thoát game. Kiểm tra timestamp offline không đồng bộ được bộ nhớ game khi có đăng nhập game đồng thời; người chơi cần giữ game đã thoát trong thao tác này. Không sửa tiến trình Java hoặc timestamp để vượt chặn.

Local đọc kết nối sẵn có từ file game trong bộ nhớ, không sửa/chép secret. Production cấu hình .env riêng, HTTPS, APP_DEBUG=false, cookie Secure và document root public. Không public source/config/log. Donate/giftcode chưa có thanh toán hoặc cấp quà.
