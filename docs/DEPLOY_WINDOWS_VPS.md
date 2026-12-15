# Triển khai Web User lần đầu trên Windows Server 2022

Đây là hướng dẫn chuẩn bị; chưa thực hiện trên production. Mọi lệnh dự án chạy tại C:\NROServer\site\nrovipxyz-web.

## 1. Sơ đồ dịch vụ

| Dịch vụ | Địa chỉ |
| --- | --- |
| VPS | 103.238.235.124 |
| MariaDB hiện có | 127.0.0.1:3306, database b |
| Java Game Server | TCP 14445, giữ nguyên |
| Web Admin | 8790, giữ nguyên |
| Web User | 127.0.0.1:8792 |
| Public | https://nrovipxyz.xyz → Cloudflare Tunnel → http://127.0.0.1:8792 |

Source web nằm riêng tại C:\NROServer\site\nrovipxyz-web. Không dừng toàn bộ IIS/MariaDB/Java, không sửa cấu hình dịch vụ khác.

## 2. Source GitHub Private và PHP

Tạo repository **Private** riêng cho source Web User. Thư mục phát triển hiện chưa có .git; nếu chưa quản lý Git, khởi tạo tại chính nrovipxyz-web, kiểm tra danh sách file trước khi commit/push. Không dùng repository downloads public để chứa source.

.gitignore loại .env, vendor, node_modules, build, SQL dump, SQLite, log và file khóa. Chỉ hai mẫu .env.example/.env.production.example được đưa vào Git. Trước commit, dùng `git status --short` và `git diff --cached`; nếu secret từng được tracked, ignore không tự gỡ nó. Không đặt token/password trong remote URL, script hay tài liệu. Chưa tạo remote hoặc push trong phiên cập nhật này.

Clone repository private vào đúng thư mục VPS bằng phương thức xác thực GitHub bạn quản lý. Giữ thông tin xác thực ngoài source.

PHP tại C:\PHP cần php.exe và php-cgi.exe, PHP 8.4 x64; FastCGI nên dùng bản NTS tương thích máy chủ. Bật các extension Laravel cần (Ctype, cURL, DOM/XML, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer), pdo_mysql và Zip để cài gói thuận tiện. Kiểm tra:

```powershell
C:\PHP\php.exe -v
C:\PHP\php.exe --ini
C:\PHP\php.exe -m
```

Cài Composer, Git. Node.js 22+ chỉ cần khi build trên VPS; có thể build trên máy phát triển và chép nguyên public/build gồm manifest.json lên VPS. Không dùng Vite dev server khi chạy chính thức. Composer cần gọi đúng C:\PHP\php.exe (đặt C:\PHP đầu PATH trong shell cài đặt).

## 3. Cài dependencies và .env lần đầu

```powershell
Set-Location -LiteralPath 'C:\NROServer\site\nrovipxyz-web'
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
```

Nếu build tại VPS:

```powershell
npm.cmd ci --no-audit --no-fund
npm.cmd run build
```

**Chỉ khi chưa có .env**, sao chép mẫu production; không ghi đè .env có sẵn:

```powershell
if (-not (Test-Path -LiteralPath '.env')) {
    Copy-Item -LiteralPath '.env.production.example' -Destination '.env'
}
```

Điền DB_USERNAME và DB_PASSWORD của kết nối MariaDB hiện có trực tiếp tại VPS, không gửi vào chat/Git. Đặt giá trị có ký tự đặc biệt trong dấu nháy theo định dạng dotenv.

Các giá trị production cần giữ:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://nrovipxyz.xyz
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=b
SESSION_DRIVER=file
SESSION_COOKIE=nrovipxyz_portal_session
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_DOMAIN=null
CACHE_STORE=file
QUEUE_CONNECTION=sync
TRUSTED_PROXIES=127.0.0.1,::1
```

APP_KEY chỉ tạo **một lần khi cài mới và còn trống**:

```powershell
C:\PHP\php.exe artisan key:generate
```

Không chạy lại lệnh trên khi cập nhật hoặc di chuyển site đã có APP_KEY; giữ nguyên khóa. Launcher và composer setup không tự sinh khóa/.env.

```powershell
C:\PHP\php.exe artisan config:clear
C:\PHP\php.exe artisan portal:check-db
C:\PHP\php.exe artisan config:cache
C:\PHP\php.exe artisan view:cache
```

portal:check-db chỉ đọc kiểm tra kết nối và cột account. Không chạy migrate, migrate:fresh, seed, import SQL, setup-auth hoặc tạo lại database. Session/cache dùng file; không cần thêm bảng. Đăng nhập vẫn dùng account hiện có.

## 4. Chạy thử với run.bat

Mở run.bat tại thư mục source: dùng C:\PHP\php.exe, bind 127.0.0.1:8792. Thiếu .env/APP_KEY/vendor/build sẽ báo lỗi để bạn chuẩn bị trước. Script không chuyển sang cổng khác nếu 8792 đang bận; không dừng tiến trình khác.

```powershell
Invoke-WebRequest -Uri 'http://127.0.0.1:8792/up' -UseBasicParsing
```

Kiểm tra trang chủ, CSS/JS và ảnh. Với cấu hình production Secure cookie, kiểm tra đăng nhập qua tên miền HTTPS/Tunnel; HTTP loopback chỉ dùng kiểm tra origin. Không hạ bảo vệ cookie/CSRF của production để thử đăng nhập qua HTTP.

Dừng run.bat bằng Ctrl+C trước khi chuyển sang IIS cùng cổng. PHP built-in server chỉ dùng thử.

## 5. IIS + FastCGI chính thức

1. Bật IIS CGI/FastCGI, Static Content, Default Document và cài URL Rewrite. Giữ nguyên site/pool đang chạy Web Admin.
2. Tạo application pool riêng **NROVIPXYZ-User**, .NET CLR = No Managed Code; với PHP x64 đặt Enable 32-Bit Applications = False.
3. Tạo site riêng **NROVIPXYZ-User**, physical path **C:\NROServer\site\nrovipxyz-web\public**, binding HTTP IP **127.0.0.1**, port **8792**, hostname để trống để nhận Host do Tunnel chuyển tiếp. Không trỏ IIS vào thư mục gốc source.
4. Cấu hình FastCGI application C:\PHP\php-cgi.exe; Handler Mapping **chỉ cho site Web User**: request path *.php, module FastCgiModule, executable C:\PHP\php-cgi.exe, resource File. Kiểm tra FastCGI dùng đúng C:\PHP\php.ini, các extension/giới hạn PHP như bước 2. Không thay handler toàn bộ site đang chạy.
5. Dùng Application Pool Identity và Anonymous Authentication = Application pool identity. Cấp Read & Execute cho pool riêng trên source/PHP; cấp Modify **chỉ** storage và bootstrap\cache. Không cấp Full Control toàn bộ source hoặc thư mục game.
6. public/web.config đã có rewrite về index.php, chặn đường dẫn nhạy cảm và MIME WebP. Giữ file này. Kiểm tra /up, /cam-nang và /build/... thực sự trả đúng nội dung.
7. Khởi động riêng pool/site Web User và kiểm tra http://127.0.0.1:8792/up. Không dùng iisreset vì ảnh hưởng Web Admin.

Cloudflared giữ Host của request public. PHP phải nhận được X-Forwarded-Proto=https từ Tunnel; Laravel chỉ tin loopback, không tin tùy ý X-Forwarded-Host. Không thêm redirect HTTP→HTTPS ở origin khiến Tunnel gọi HTTP bị vòng lặp.

Tham khảo [Microsoft FastCGI](https://learn.microsoft.com/en-us/iis/configuration/system.webserver/fastcgi/).

## 6. Cloudflare Tunnel và HTTPS

Trong Cloudflare, chọn/tạo Tunnel cho VPS và route public hostname **nrovipxyz.xyz** đến service type **HTTP**, URL **127.0.0.1:8792**. Chỉ thêm route này, không thay entry cho dịch vụ khác. Không cần mở 8792, MariaDB hoặc PHP ra Internet. Không tạo A record trỏ thẳng IP VPS để thay Tunnel.

Quản lý connector/service theo hướng dẫn dashboard Cloudflare trên chính VPS. Token Tunnel/credentials giữ ngoài repository; không đưa vào .env.example, lệnh chia sẻ hoặc Git. Không cấu hình HTTP Host Header override thành localhost. Route DNS cho hostname phải trỏ về Tunnel theo Cloudflare; xử lý bản ghi xung đột của chính hostname này trước khi bật.

Bật chuyển hướng khách HTTP sang HTTPS ở Cloudflare. APP_URL khai báo HTTPS trong .env; ứng dụng không hardcode domain. Giữ Secure + HttpOnly + SameSite=Lax, cookie host-only, CSRF mặc định cho các POST. Sau chỉnh .env chạy lại config:cache; danh sách trusted proxies được lưu cùng config cache.

Không tạo Cache Everything cho HTML. Nếu có cache rule tùy chỉnh, bypass trang đăng nhập/tài khoản và request có session cookie; chỉ cache asset tĩnh. Không dùng cache public cho nội dung tài khoản hoặc form có CSRF token.

Kiểm tra qua https://nrovipxyz.xyz:
- Trang chủ/cẩm nang mở được khi chưa đăng nhập.
- CSS/JS/ảnh tải thành công, không mixed content; form/redirect giữ HTTPS.
- Cookie nrovipxyz_portal_session có Secure, HttpOnly, SameSite=Lax, không Domain rộng.
- Đăng nhập/đăng xuất bằng account game, mở đúng mục tài khoản; POST thiếu/sai CSRF bị từ chối.
- Web Admin 8790, Java 14445 và MariaDB tiếp tục hoạt động.

Tham khảo [Cloudflare Tunnel routing](https://developers.cloudflare.com/tunnel/concepts/routing/) và [Laravel trusted proxies](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies).

## 7. Bật tải GitHub Releases sau khi upload

Repository public riêng: https://github.com/truongthanh05/nrovipxyz-downloads. Tạo Release và upload **đúng tên** NROVIPXYZ_Setup.exe, NROVIPXYZ.apk. Release không được để draft; latest phải trỏ tới bản phát hành mong muốn.

Mẫu .env có URL latest/download và ba cờ DOWNLOAD_WINDOWS_ENABLED=false, DOWNLOAD_ANDROID_ENABLED=false, DOWNLOAD_IOS_ENABLED=false. Chỉ nền tảng đã bật và có URL HTTPS mới cho tải. iOS dùng asset `NROVIPXYZ-iOS.ipa`: upload vào Release mới nhất rồi đặt `DOWNLOAD_IOS_ENABLED=true` và `DOWNLOAD_IOS_URL=https://github.com/truongthanh05/nrovipxyz-downloads/releases/latest/download/NROVIPXYZ-iOS.ipa` trong .env. Nếu tạo Release mới, nhớ giữ cả asset PC/APK trong Release mới để các URL latest/download không mất file. Nút iOS tải IPA; việc cài/chạy còn cần bản ký và cách phân phối phù hợp.

Sau khi tự kiểm tra file tải được từ GitHub, đổi cờ tương ứng thành true trong .env rồi chạy config:cache. Có thể chỉ bật một nền tảng. URL phải là HTTPS; metadata VERSION/UPDATED_AT/SHA256 vẫn là tùy chọn. App không tự gọi GitHub kiểm tra Release theo từng request.

Khách bấm nút đi thẳng URL GitHub, không cần đăng nhập, không tạo request tải file qua VPS. Không cần R2/access key/CDN mới. Xem [GitHub linking to release assets](https://docs.github.com/en/repositories/releasing-projects-on-github/linking-to-releases).

## 8. Cập nhật thủ công và giữ cấu hình

Sao lưu riêng .env/APP_KEY và cấu hình IIS bên ngoài public, lưu ở nơi giới hạn quyền. Không thêm chúng vào Git. Nếu thư mục VPS chưa là clone, chuyển sang clone private có kiểm soát trước khi dùng git pull; không ghi đè thư mục đang chứa .env mà chưa giữ bản sao.

1. Dừng **chỉ** pool/site NROVIPXYZ-User hoặc cửa sổ run.bat đang chạy. Giữ nguyên Java, MariaDB, Web Admin và Tunnel.
2. Tại thư mục Web User chạy `git pull --ff-only`. Nếu có xung đột, xử lý có chủ ý, không git reset --hard để xóa cấu hình.
3. Nếu composer.lock đổi: `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`. Không composer update trên VPS.
4. Nếu package-lock.json/resources đổi: `npm.cmd ci --no-audit --no-fund`, `npm.cmd run build`; hoặc chép public/build đã build từ cùng commit.
5. Đọc thay đổi .env.production.example và bổ sung **chỉ biến mới cần dùng** vào .env cũ. Không chép đè mẫu và không key:generate lại.
6. Chạy `C:\PHP\php.exe artisan config:cache`, `C:\PHP\php.exe artisan view:cache`.
7. Khởi động lại **riêng** pool/site Web User hoặc run.bat để thử; kiểm tra /up và hostname HTTPS.

Không có update-web.bat; cập nhật theo từng bước trên. Nếu cần quay lại code cũ, giữ .env, APP_KEY, storage phiên làm việc và database b; không restore DB để rollback website.
