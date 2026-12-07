# Trạng thái

Đã có giao diện diễn đàn gọn, 16 bài hướng dẫn, ba nút tải/contact chờ link và icon copy từ game. Đăng nhập trực tiếp bằng username/password trong b.account, không đăng ký. Khách đọc được nội dung; người đăng nhập mới mở donate/giftcode/lịch sử. Có logout và đổi mật khẩu.

Đã bỏ bước tạo hai user DB và Java gateway. Local chỉ cần MySQL đang chạy và run-local.bat. Đã thử đăng nhập/đăng xuất bằng tài khoản mẫu người dùng cung cấp trên DB thật.

Donate/giftcode, QR, đối soát, nạp tiền và cấp quà giữ trống theo yêu cầu. Khi phát triển sau mới dùng các bảng payment/delivery hiện có và thiết kế luồng cấp quà đúng với game. Đăng bài/CMS cũng chưa triển khai.

Chưa triển khai lên VPS hoặc đổi DNS/Tunnel/cổng game. Không chỉnh source Java, Unity, Web Admin hoặc tạo/import lại schema b.
