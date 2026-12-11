# SePay – MBBank – Coin và phần thưởng

Ngày bàn giao: 11/12/2026. Ba repository đều làm trên `feat/donate`:
`NRONG_source`, `nrovipxyz-web`, `webadmin_update`. Không sửa Unity.

## 1. Phạm vi và quy tắc đang dùng

Chỉ triển khai ba nhóm thưởng nạp và đổi Coin trên Web User:

1. **Nạp đầu:** xét giao dịch tiền thật được xác nhận thành công đầu tiên của tài
   khoản, lấy đúng một mốc cao nhất đạt được. Tạo đơn, hết hạn, hủy hoặc giao dịch
   chưa được đối soát không tiêu quyền nạp đầu. Giao dịch thành công đầu tiên dưới
   mốc thưởng vẫn kết thúc quyền nạp đầu; không tích lũy riêng cho nhóm này.
2. **Nạp thường:** tổng Coin thực nhận từ các lần nạp thành công; tiêu Coin không
   làm giảm tổng này. Nhận đủ các mốc đã đạt, mỗi mã mốc một lần suốt tài khoản.
   Nạp đầu cũng được tính vào tiến độ này.
3. **VIP ngày:** mỗi ngày có ít nhất một lần nạp được xác nhận sẽ tính một ngày.
   Ngày 1 chỉ có thưởng thường. Từ ngày 2 xét bảng VIP theo ngày liên tiếp và tổng
   Coin nạp trong ngày. Bỏ một ngày sẽ về ngày 1 khi nạp lại. Dùng nhóm ngày VIP
   cao nhất đã đạt, không cộng thêm quà các nhóm ngày trước; đến ngày vượt bảng
   thì dùng nhóm ngày cuối. Mỗi mốc của nhóm ngày đó chỉ nhận một lần mỗi ngày.

**Ngày nạp là ngày hệ thống xác nhận/cộng Coin thành công theo giờ Việt Nam.**
Giao dịch cần đối soát thủ công sẽ tính ngày quản trị xác nhận, không truy ngược
chuỗi VIP vào ngày ngân hàng ghi nhận. Thời gian ngân hàng vẫn được dùng riêng
để xác định đúng lịch sử cấp VA. Quy tắc này tránh thay đổi các ngày thưởng đã
phát khi webhook/API đến không theo thứ tự.

Coin mặc định: 1 VNĐ = 2 Coin. Các mệnh giá, hệ số, mốc và phần thưởng đều chỉnh
trên Web Admin. Mốc/quà mặc định là cấu hình khởi đầu để BQT kiểm tra cân bằng,
không phải quyết định mở thanh toán thật. Nạp đầu mặc định 500.000 Coin nhận
2.000 thỏi vàng; 1.000.000 Coin nhận cải trang ID 1693 và 5.000 thỏi. Mốc thường
mỗi 200.000 Coin đến 2.000.000 nhận 500 thỏi/mốc. VIP ngày 2–7 có quà tăng dần.
Hãy kiểm tra và sửa các giá trị này trước khi mở thật.

Các gói đổi thỏi/hồng ngọc dùng bảng trong file người dùng gửi: từ 10.000 Coin
đổi 2.000 thỏi hoặc 20.000 HN, đến 1.000.000 Coin đổi 300.000 thỏi hoặc 3.000.000
HN. Không thêm nội tại farm, NPC đổi Coin hay hộp quà ngẫu nhiên ngoài phạm vi
ba cơ chế và đổi thưởng trên website đã yêu cầu.

## 2. Module đã rà soát và kiến trúc

- Web User Laravel: `GameAccounts`, `GameAccount`, `AccountController`, routes,
  phiên/cookie/proxy/CSRF, trang donate/lịch sử đang chờ triển khai.
- Web Admin PHP: `Panel`, `AdminAuth`, `AdminRequest`, router, giao diện quản trị,
  `AdminOperations`, biên nhận cấp đồ và đường dẫn cấu hình game.
- Java: `AdminItemGrants`, `AdminGiftcodes`, `PlayerDAO`, `Client`,
  `MaintenanceWork`, `ServerManager`, cơ chế snapshot hành trang/tiền và lưu thoát.
- Đã đọc DDL các bảng thanh toán trong `SRC_NRO/b.sql`. Không import các INSERT
  hoặc dữ liệu người chơi từ file này. Ba JSON SePay được đọc làm mẫu cấu trúc;
  không sao chép dữ liệu giao dịch cá nhân vào source/fixture.

Luồng chính:

```text
Web User -> tạo đơn + giữ VA trong MariaDB
SePay webhook/API -> chuẩn hóa -> giao dịch ngân hàng + đối soát
                -> transaction: cộng sổ Coin + ghi mốc đã nhận + outbox quà
Java worker -> khóa nhân vật online -> transaction: ghi túi/tiền + biên nhận
           -> cập nhật RAM -> thông báo game -> hoàn tất đơn
Web User polling / lịch sử; Web Admin quản trị cùng DB và cùng payment core
```

Coin là ví riêng trong `web_coin_accounts`, không dùng `account.thoi_vang` hay
sửa JSON nhân vật từ PHP. Java cấp vật phẩm và tài nguyên game bằng snapshot
RAM hiện tại, cùng khóa với cơ chế lưu nhân vật. Dùng lại bộ lập kế hoạch túi và
kiểm tra option của `AdminItemGrants`. Người offline giữ quà trong outbox; không
cần online lúc thanh toán. Khi đăng nhập xong, không giao dịch và đủ chỗ, Java
tự cấp. Túi/tài nguyên đầy giữ quyền nhận và thử lại, không trừ Coin lần nữa.

## 3. VA pool và giao dịch muộn

- Đồng bộ API toàn bộ các trang, không cố định 2 VA mẫu hoặc giới hạn 50 VA.
- Chỉ VA active/official/static thuộc đúng bank ID được cấp mới.
- Trạng thái ngân hàng và cờ tạm ngừng của admin độc lập với RESERVED/COOLDOWN.
- Mỗi tài khoản tối đa một đơn đang chờ; các tab/reload trả lại đơn đó.
- Giữ VA mặc định 600 giây. Thanh toán, hủy hoặc hết hạn đưa VA vào cooldown
  300 giây. Tác vụ nền hoặc request tiếp theo sẽ cập nhật trạng thái hết hạn.
- Mọi chuyển trạng thái tài chính giữ khóa một dòng settings trước khi khóa VA,
  đơn và ví, tránh vòng chờ ngược thứ tự. Gọi HTTP SePay luôn ngoài transaction.
  Unique keys bảo vệ request, giao dịch, match, sổ Coin và quyền thưởng.
- Thêm lịch sử cấp phát và chủ sở hữu cặp **VA + mệnh giá**. Một cặp đã dùng cho
  tài khoản A không được cấp lại cho tài khoản B. VA vẫn có thể luân phiên cho
  người khác ở mệnh giá khác. Không xóa bản ghi chủ sở hữu để làm trống kho.

**Giới hạn cần biết:** giữ nguyên mệnh giá, VA tĩnh và không nhận diện bằng nội
dung có nghĩa không thể chứng minh QR cũ đã hết khả năng nhận tiền. Với 50 VA,
các cặp của một mệnh giá có thể hết cho người mới dù VA đang AVAILABLE. Khi đó
website báo bận; BQT cần bổ sung VA rồi đồng bộ. Không tự tăng/giảm số tiền chuyển
hoặc cấp nhầm cặp cho người khác để vượt hạn chế này.

Giao dịch đúng VA/tiền, có mã tham chiếu và thời gian ngân hàng nằm trong đúng
khoảng cấp phát mới được tự xác nhận. Webhook đến chậm nhưng ngân hàng ghi nhận
trong hạn vẫn có thể khớp đơn hết hạn. Chuyển sau hạn, sau hủy, thiếu/thừa tiền,
vào tài khoản chính, không có VA, thời gian không hợp lệ hoặc mơ hồ đều giữ
đối soát. Nội dung chuyển khoản không dùng để nhận diện người chơi.

## 4. Chống cộng trùng và khôi phục

- Webhook và API có ID khác nhau: lưu khóa sự kiện riêng theo nguồn. Khóa giao
  dịch chung là SHA-256(bank ID + chiều + mã tham chiếu ngân hàng). Cùng khóa
  nhưng lệch VA, thời gian hoặc số tiền được báo đối soát, không tự cấp thêm.
- Thiếu mã tham chiếu chung không được tự động cộng hay ghép thủ công. Cần tìm
  giao dịch đầy đủ bên SePay trước. Thử lại không tạo giao dịch tiền thật mới.
- Match unique theo giao dịch và attempt; ledger unique theo đơn; mốc unique
  theo tài khoản/loại/mã mốc/kỳ. Ví bị khóa trong transaction cộng/trừ.
- Đổi Coin trừ ví và tạo toàn bộ outbox cùng commit. Nếu lỗi SQL, cả hai rollback.
- Java ghi túi/tiền, biên nhận và trạng thái delivered trong cùng transaction.
  Nếu mất ACK của COMMIT, đọc biên nhận bằng kết nối mới để quyết định cập nhật
  RAM. Nếu DB vẫn mất kết nối, giữ snapshot chưa xác định, đóng kết nối người
  chơi và chặn `PlayerDAO.savePlayerChecked` ghi RAM cũ trước khi giải quyết.
- Bảo trì chặn worker theo `MaintenanceWork`. Các lần lưu thoát vẫn dùng cơ chế
  pending save trước đó; không bỏ chặn đăng nhập để vượt lỗi.
- Nếu dừng ngay sau commit quà, PHP có thể hoàn tất trạng thái đơn từ các dòng
  outbox đã delivered trong lần bảo trì trạng thái tiếp theo.

Đơn exchange dùng khung `web_orders` hiện có, nhưng loại tiền ghi rõ trong
`web_order_finance.kind`. `web_orders.total_vnd` của đơn exchange chứa giá Coin
để tái dùng ràng buộc hiện có; tuyệt đối lọc `kind='deposit'` khi tính doanh thu.
Dashboard thanh toán đã lọc riêng và doanh thu tính theo ngày xác nhận.

## 5. Web Admin

Tab **Nạp Coin · SePay** dùng đăng nhập, kiểm tra nguồn request và CSRF hiện có.
Cả hai mã quản trị hợp lệ của panel có quyền quản lý module; không mở API công
khai cho người chơi. Module đọc cấu hình SePay trong `.env` Web User, không có
bản Token riêng gây lệch cấu hình.

Có tổng quan tiền vào/tiền được xác nhận, đơn và quà chờ cấp; kho VA; đồng bộ VA;
đối soát API; lịch sử cấp phát; giao dịch cần xem lại; cấu hình mệnh giá, hệ số,
thời gian giữ/cooldown; bật/tắt đơn mới và đổi Coin; editor từng mốc/quà/option;
ghép giao dịch đã lưu vào đúng đơn và thử lại cùng lượt cấp quà.

Giữ **ID mốc ổn định** khi chỉ tăng quà sự kiện. Đổi ID tạo quyền thưởng mới và
có thể cho tài khoản nhận lại. Cấu hình được snapshot khi tạo đơn: tăng quà hôm
nay không âm thầm sửa quyền thưởng của đơn đã tồn tại. Mốc thường không tự reset
kỳ; muốn kỳ/sự kiện mới dùng mã mốc mới một cách có chủ ý.

Reward ID: `-1` vàng, `-2` ngọc, `-3` HN, `-4` coupon, còn lại ID vật phẩm. Option
nhập `30:1;50:20`; để trống dùng mặc định, nút **Không option** là bộ option rỗng
riêng. ID/option được kiểm tra theo catalog khi lưu cấu hình. Quà đã snapshot
không bị sửa theo template nếu đã cấu hình option cụ thể; mặc định được Java
lấy tại lúc cấp.

Thao tác ghép thủ công yêu cầu lý do, đúng số tiền đơn và giao dịch ngân hàng
thực đã lưu, chưa cấp cho đơn khác. Nhật ký ghi người làm và trạng thái liên
quan. Thiếu/thừa tiền vẫn chờ xử lý; chưa có API hoàn tiền hoặc nút tự ghi thêm
tiền nhận từ ngân hàng. Không tự sửa số tiền/mốc hoặc tự hoàn tiền thật.

## 6. Bảng/migration

`nrovipxyz-web/payments/schema.sql` tái dùng 13 bảng: `web_payment_methods`,
`web_products`, `web_orders`, `web_order_items`, `web_order_rewards`,
`web_bank_transactions`, `web_payment_attempts`, `web_payment_events`,
`web_payment_matches`, `web_reward_deliveries`, `web_delivery_attempts`,
`web_game_delivery_receipts`, `web_audit_logs`.

`extensions.sql` thêm 10 bảng: `web_deposit_settings`, `web_coin_accounts`,
`web_coin_ledger`, `web_virtual_accounts`, `web_va_allocations`,
`web_va_amount_owners`, `web_order_finance`, `web_bank_transaction_details`,
`web_deposit_reward_claims`, `web_payment_sync`.

Cài bằng lệnh riêng có `--confirm`; không tự chạy trong HTTP, Git pull hoặc
khởi động Java. Chỉ CREATE IF NOT EXISTS và seed settings nếu chưa có; không
DROP/TRUNCATE/restore/import player. Migration không sửa cấu trúc bảng game.

## 7. Endpoint

| Quyền | Method/path | Công dụng |
|---|---|---|
| Công khai | GET `/top-nap` | 10 tên nhân vật, tổng VND được xác nhận, giảm dần |
| Tài khoản | GET `/tai-khoan/donate` | Coin, ba bảng thưởng, đổi quà, lịch sử |
| Tài khoản + CSRF | POST `/tai-khoan/donate` | Chọn mệnh giá server cho phép và tạo đơn |
| Tài khoản | GET `/tai-khoan/donate/{id}` | Poll trạng thái, chỉ đơn của tài khoản |
| Tài khoản + CSRF | POST `/tai-khoan/donate/{id}/huy` | Hủy, không bỏ cooldown |
| Tài khoản + CSRF | POST `/tai-khoan/doi-coin` | Chọn SKU, giá/quà lấy từ backend |
| SePay API Key | POST `/api/webhooks/sepay` | Nhận JSON, không cần phiên user/CSRF |
| Admin | GET `/api/payments/report` | Tổng quan/lịch sử/cấu hình |
| Admin + CSRF | POST `/api/payments/settings` | Sửa cấu hình có revision |
| Admin + CSRF | POST `/api/payments/sync-va` | Đọc tất cả VA từ API |
| Admin + CSRF | POST `/api/payments/reconcile` | Đọc giao dịch API và xử lý bù |
| Admin + CSRF | POST `/api/payments/va` | Cho/ngừng cấp mới, không ép giải phóng |
| Admin + CSRF | POST `/api/payments/match` | Đối soát đúng giao dịch/đơn |
| Admin + CSRF | POST `/api/payments/retry` | Thử lại cùng outbox, không tạo quà mới |

Đã bỏ route GET/POST đổi mật khẩu và các nút tương ứng khỏi Web User. Giữ đăng
nhập/đăng xuất tài khoản game hiện có. Giftcode cũ vẫn theo luồng hiện có; không
thay thế bằng hệ thống quà nạp. Lịch sử Coin/nạp/đổi/quà nằm trong trang nạp;
lịch sử đăng nhập và giftcode cũ giữ nguyên ở mục Lịch sử.

## 8. Cấu hình và triển khai lần đầu trên VPS Windows

Vẫn dùng DB `b` tại `127.0.0.1:3306`, Java 14445, Admin 8790, Web User 8792,
PHP `C:\PHP`, domain/tunnel hiện có. Không mở thêm cổng Internet hay MariaDB.

1. Bảo trì bằng Web Admin, đợi xác nhận đã lưu xong trước khi dừng Java. Backup
   theo quy trình hiện có. Không restore backup để cập nhật source.
2. Cập nhật ba repo đúng nhánh đã review. Giữ `.env`, APP_KEY, game config,
   khóa admin, cấu hình tunnel và backup. Không dùng `git add .` nếu còn log,
   `.env`, SQL chứa người chơi hoặc các JSON SePay cá nhân chưa được bỏ qua.
3. Tại thư mục Web User trên VPS, chạy theo thứ tự:

```powershell
Set-Location C:\NROServer\site\nrovipxyz-web
composer install --no-dev --optimize-autoloader
C:\PHP\php.exe artisan payments:install --confirm
```

Không chạy `migrate:fresh`, import `b.sql`, restore binlog, reset account hoặc
`key:generate` khi cập nhật. CSS/JS thanh toán dùng file public riêng nên không
bắt buộc npm build cho riêng bản này; giữ assets build đang dùng của website.

4. Điền trực tiếp vào `.env` Web User, theo `.env.production.example`:

```dotenv
SEPAY_ENABLED=false
SEPAY_API_BASE_URL=https://userapi.sepay.vn/v2
SEPAY_API_TOKEN=
SEPAY_WEBHOOK_API_KEY=
SEPAY_BANK_CODE=MB
SEPAY_BANK_BIN=970422
SEPAY_BANK_ACCOUNT=0368582563
SEPAY_BANK_ACCOUNT_ID=5b1c2775-f52c-11f1-8895-0afffe87053b
SEPAY_ACCOUNT_NAME="TO TRUONG TRUONG THANH"
SEPAY_DEFAULT_CONTENT="NAP GAME"
SEPAY_RECONCILE_FROM="2026-12-11 00:00:00"
```

Tạo một Webhook Key riêng, khác API Token; ví dụ chạy local trên VPS:

```powershell
C:\PHP\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Chép kết quả vào `.env` và giao diện SePay, không gửi vào chat/Git. `.env` thật
được giữ nguyên trong lần code này. Giữ cấu hình HTTPS/proxy/session hiện có.

5. Nếu Web User không ở cạnh `webadmin_update`, đặt biến môi trường khi chạy
   panel, rồi khởi động panel lại:

```powershell
$env:NRO_PAYMENT_WEB_ROOT='C:\NROServer\site\nrovipxyz-web'
```

Đường dẫn mặc định là thư mục `../nrovipxyz-web`. Panel dùng vendor và payment
core từ Web User; phải đưa cả thư mục `payments` lên cùng repo Web User.

6. Review cấu hình/mốc/option trên tab thanh toán. Đồng bộ VA bằng nút quản trị;
   Token chỉ cần quyền đọc VA/giao dịch, không cần quyền tạo VA. Trường hợp API
   trả rỗng/lỗi: xem trạng thái sync, giữ kho cũ và không xóa VA bằng tay.

7. Build và chạy lại Java bằng quy trình `SRC_NRO/run-power-v2.bat` hiện có, với
   biến môi trường dưới đây được đặt cho tiến trình Java **sau khi cài schema**:

```powershell
$env:NRO_WEB_PAYMENTS_ENABLED='true'
# Sau đó chạy lệnh khởi động game hiện tại của bạn.
```

`PaymentDeliveries.start()` không tự tạo bảng và mặc định không chạy nếu thiếu
biến này. Nếu schema chưa có, worker báo lỗi rồi không bật; cài schema và restart.
Không cần build EXE/APK mới. Java không gọi SePay và không cần Token ngân hàng.

8. Tạo Webhook trên SePay cho tài khoản MBBank này:

   - URL: **`https://nrovipxyz.xyz/api/webhooks/sepay`**.
   - Sự kiện: tiền vào. JSON. Phương thức: **API Key**.
   - Key là `SEPAY_WEBHOOK_API_KEY`; không phải `SEPAY_API_TOKEN`.
   - Không lọc theo tiền tố nội dung chuyển khoản; nếu lọc VA, bảo đảm gồm toàn bộ
     kho VA hiện tại và các VA thêm sau này.
   - Bật retry khi máy chủ trả lỗi theo giao diện SePay hiện hành.

Webhook kiểm tra `Authorization: Apikey ...` và chỉ trả `{"success":true}` sau
khi đã lưu/đối soát bền vững. Đây là định dạng phản hồi được SePay công bố trong
[tài liệu Webhook](https://docs.sepay.vn/tich-hop-webhooks.html).

9. Chạy thử staging/fixture và chức năng gửi thử webhook của SePay trước khi
   đổi `SEPAY_ENABLED=true`. Sau khi sửa `.env`, cập nhật cache:

```powershell
C:\PHP\php.exe artisan config:cache
```

Không bật thanh toán khi ngân hàng/VA/Token/mốc/quà chưa kiểm tra đủ. Admin đọc
`.env` trực tiếp; Laravel dùng config cache, nên cần cache lại sau mỗi thay đổi.

10. Task Scheduler trên Windows chạy mỗi phút:

```text
Program: C:\PHP\php.exe
Arguments: artisan schedule:run
Start in: C:\NROServer\site\nrovipxyz-web
```

Chọn chạy khi không đăng nhập, chạy lại khi lỡ lịch và không chạy chồng tác vụ.
Tạo trigger định kỳ 1 phút và khi máy khởi động. Scheduler gọi `payments:tick`;
webhooks là kênh chính, API giao dịch mặc định mỗi 5 phút, VA mỗi giờ. Lỗi sync
backoff 5 phút; 401/403/429 không lặp liên tục. Có advisory lock ngăn job cùng
loại chồng nhau; cursor chỉ tiến sau khi tất cả trang được xử lý, có chồng lấn
1 ngày. Có thể chạy thủ công `php artisan payments:tick --force` để kiểm tra.

SePay v2 có phân trang `page`, `per_page` và lọc khoảng ngày; implementation
đọc đến trang cuối theo [API giao dịch](https://developer.sepay.vn/vi/sepay-api/v2/giao-dich/danh-sach)
và [API VA](https://developer.sepay.vn/vi/sepay-api/v2/tai-khoan-ao/danh-sach).
Giới hạn công bố là 3 request/giây/IP; client giãn các trang và dừng khi gặp 429,
theo [tài liệu xác thực](https://developer.sepay.vn/vi/sepay-api/v2/xac-thuc).
QR dùng VA chữ/số trong trường `acc` theo
[hướng dẫn QR](https://docs.sepay.vn/tao-qr-code-vietqr-dong.html).

## 9. Kiểm thử và vận hành

Đã chạy fixture MariaDB riêng `127.0.0.1:23317/nro_payments_qa`; không kết nối
DB `b`, không dùng Token thật hay phát sinh thanh toán thật.

- PHP core: 71 kiểm tra transaction, 55 VA nhiều trang, các tab/user đồng thời,
  nhận trùng webhook/API, nhận thiếu/thừa/muộn, đối soát, tiêu Coin, VIP/reset ngày,
  cursor khi API lỗi một trang, khoản tiền của tài khoản vừa khóa và phân trang.
- Java: 27 kiểm tra với InnoDB thật, cấp item/option/tài nguyên, retry, restart,
  SQL rollback, mất ACK commit, chặn save cũ, túi đầy/bảo trì và kết nối DB UTC
  vẫn ghi thời gian cấp thưởng theo giờ Việt Nam.
- Laravel: 32 bài, 860 assertions gồm auth/session/proxy, CSRF, Webhook Key,
  payload quá lớn, public top, ẩn và đóng route đổi mật khẩu, nội dung cũ.
- Browser/HTTP: 18 kiểm tra với PHP thật và DB giả riêng: đăng nhập, tạo đơn,
  QR/countdown, webhook giả, số dư tự cập nhật, mobile và module admin/CSRF.
- Regression lưu/bảo trì: 148 assertions với pool DB = 1, lỗi SQL và thoát đồng
  thời. Regression mạng: 10.077 kiểm tra server, 289.512 kiểm tra client và 11
  kiểm tra interrupt; Unity chỉ được đọc để chạy test, không sửa source.
- Đã build JAR thành công. Các fixture yêu cầu DB riêng, không chạy trên DB
  production. Kiểm tra mất ACK còn xác nhận bước đọc biên nhận chờ khóa DB,
  không quyết định từ snapshot MVCC cũ của một transaction chưa kết thúc.

Runner PHP: `SRC_NRO/test/run_payment_qa.py --web <repo-web-user>`, cần mysqld
fixture đã chạy và đúng datadir được guard. Runner chỉ tạo lại schema QA.
Java test: `SRC_NRO/test/PaymentDeliveriesTest.java`, sau fixture PHP, không mở
listener game. `php artisan test` của Web User dùng SQLite riêng.

Trong production xem trạng thái sync, giao dịch và outbox trên tab thanh toán;
log Laravel tại `storage/logs`, log Java trong cửa sổ/log server theo cấu hình
hiện tại. Không đưa Token, khóa webhook hoặc body header xác thực vào log.

**Rollback triển khai:** tạm đóng đơn mới và đổi Coin trong admin, giữ Webhook
và đối soát hoạt động nếu có thể; chờ xử lý quà đang chờ. Nếu phải tắt nhận
Webhook, API sẽ cần đối soát bù khi mở lại. Bảo trì/lưu game trước khi dừng Java.
Rollback source bằng commit đã kiểm thử; giữ tất cả bảng, ledger và biên nhận.
Không rollback DB tài chính bằng backup cũ vì có thể làm mất dấu khoản đã cấp.

## 10. File bàn giao

Server: `PaymentDeliveries.java`; tích hợp ở `ServerManager.java`,
`PlayerDAO.java`; hai file test payment và tài liệu này. Không sửa Unity,
config DB, cơ chế quái/tiềm năng hoặc gameplay khác.

Web User: `payments/{bootstrap.php,Rules.php,SepayClient.php,PaymentService.php,
schema.sql,extensions.sql,tests/*}`; `config/payments.php`;
`app/Services/{Payments.php,GameAccounts.php}`; `app/Http/Controllers/PaymentController.php`;
`routes/{web.php,console.php}`; `bootstrap/app.php`; `SecurityHeaders.php`;
`public/payments.{js,css}`; các view account payment/top/unavailable, dashboard,
nav, home/layout; env examples và test account/payment HTTP.

Web Admin: `AdminPayments.php`, `Panel.php`, `router.php`,
`public/{page.php,payments.php,payments.js}`. Không có Token trong source.

Chưa thực hiện: cấu hình account SePay thật/Webhook thật, sync 50 VA thật,
giao dịch ngân hàng thật, deploy VPS, Git commit/push/merge. Các việc này do BQT
thực hiện sau review. Hoàn tiền thật và tự động ghi nhận khoản tiền lệch mốc
không được thực hiện; các khoản đó giữ đối soát, không âm thầm bỏ qua.
