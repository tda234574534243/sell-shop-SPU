<div align="center">

# 🛍️ Sell-Shop-SPU

### Website thương mại điện tử PHP + MySQL

Quản lý sản phẩm, đơn hàng và nội dung cửa hàng trong một ứng dụng web; có thể chạy nhanh bằng Docker Compose trên Windows.

![PHP 8.2](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MySQL 8.4](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Docker Compose](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Node.js 22](https://img.shields.io/badge/Node.js-22-339933?logo=nodedotjs&logoColor=white)

[Chạy với Docker](#chạy-nhanh-với-docker) ·
[Cài local](#chạy-local-bằng-xampp) ·
[Kiểm thử](#kiểm-thử) ·
[Tài liệu](#tài-liệu-liên-quan)

</div>

---

## 🧭 Mục lục

- [Giới thiệu](#giới-thiệu)
- [Tính năng](#tính-năng)
- [Kiến trúc](#kiến-trúc)
- [Chạy nhanh với Docker](#chạy-nhanh-với-docker)
- [Chạy local bằng XAMPP](#chạy-local-bằng-xampp)
- [Cấu hình tích hợp](#cấu-hình-tích-hợp)
- [Kiểm thử](#kiểm-thử)
- [Cấu trúc dự án](#cấu-trúc-dự-án)
- [Bảo mật và triển khai](#bảo-mật-và-triển-khai)
- [Tài liệu liên quan](#tài-liệu-liên-quan)

## Giới thiệu

**Sell-Shop-SPU** là ứng dụng bán hàng trực tuyến xây dựng bằng PHP và MySQL, phù hợp cho học tập, phát triển và thử nghiệm. Giao diện PHP kết hợp JavaScript; các chức năng nghiệp vụ được tổ chức trong controller và model thay vì phụ thuộc vào một framework lớn.

> **Luồng đơn hàng:** Trình duyệt → `controller/c_thanhToan.php` → kiểm tra và tính toán ở server → lưu đơn vào MySQL → chuyển sang VNPay nếu chọn thanh toán trực tuyến.

## Tính năng

| Khu vực | Chức năng |
| --- | --- |
| 🛒 Cửa hàng | Duyệt và tìm sản phẩm, giỏ hàng, wishlist, voucher, thanh toán và theo dõi đơn hàng |
| ⭐ Đánh giá | Khách đã mua có thể đánh giá sản phẩm kèm tối đa 3 ảnh minh chứng |
| 🧑‍💼 Quản trị | Quản lý dữ liệu cửa hàng, tài khoản, đơn hàng, thông báo và cài đặt |
| 🧱 Page Editor | Tạo trang và sắp xếp block nội dung; hỗ trợ undo/redo |
| 📊 Báo cáo | Thống kê doanh thu, sản phẩm và người dùng trực tuyến |
| 💳 Tích hợp | VNPay; chatbot Node.js tùy chọn kết nối Gemini |
| ✉️ Cấu hình | Cài đặt email SMTP và các thông tin dịch vụ từ trang quản trị |

## Kiến trúc

```text
Trình duyệt
    │ HTML / JavaScript / AJAX
    ▼
Apache + PHP ───────► MySQL
    │
    ├── VNPay (chuyển hướng thanh toán và xử lý kết quả)
    └── Node.js chatbot ─────► Gemini API
```

| Thành phần | Vai trò |
| --- | --- |
| `controller/` | Nhận request và điều phối nghiệp vụ |
| `model/` | Truy cập MySQL và xử lý dữ liệu |
| `template/`, `public/` | Giao diện, tài nguyên CSS/JS và thành phần dùng chung |
| `admin/` | Trang quản trị và Page Editor |
| `chatbot/` | Dịch vụ Node.js làm proxy cho chatbot |
| `install/` | Schema và script cài đặt database |

## Chạy nhanh với Docker

### Yêu cầu

- Windows với Docker Desktop đang chạy.
- Docker Compose v2.

### Khởi động

Mở PowerShell hoặc Command Prompt tại thư mục chứa `run.bat`, sau đó chạy:

```powershell
.\run.bat
```

Script sẽ build các image, khởi động PHP/Apache, MySQL và chatbot, rồi in URL để mở ứng dụng. Website dùng một cổng trống trong khoảng `8080–8090`; chatbot dùng cổng `3000`. Ở lần chạy đầu, MySQL nạp `install/full_schema.sql` vào database mới.

Mặc định Docker Compose dùng cổng `8080`; `run.bat` chọn cổng trống trong khoảng trên. Nếu muốn cố định cổng `8000`, đặt `APP_PORT=8000` trong `.env`. URL dùng trong email và callback được tạo theo `APP_BASE_URL` (mặc định theo `APP_PORT`), tránh liên kết trỏ nhầm sang cổng cũ.

Xác minh email khi đăng ký là tùy chọn trong Docker: mặc định `EMAIL_VERIFICATION_REQUIRED=false` để có thể đăng nhập ngay khi SMTP chưa cấu hình. Bật `EMAIL_VERIFICATION_REQUIRED=true` để bắt buộc xác thực cho tài khoản thường; admin vẫn có thể đăng nhập khi tài khoản cũ chưa xác thực. Khi triển khai public, hãy bật xác minh và cấu hình Gmail SMTP.

Có thể tạo file cấu hình local từ mẫu bằng `Copy-Item .env.example .env`. Để đổi cổng sang `8000`, đặt `APP_PORT=8000` trong `.env` (hoặc `$env:APP_PORT='8000'` trước khi chạy `.\run.bat`); nếu dùng URL public tùy chỉnh, đặt thêm `APP_BASE_URL` đúng theo URL đó.

### Lệnh hữu ích

```powershell
# Xem log dịch vụ
docker compose logs -f app db chatbot

# Dừng container, giữ lại dữ liệu
docker compose down
```

> **Lưu ý dữ liệu:** Database, ảnh tải lên, dữ liệu Page Editor và phiên đăng nhập được lưu trong Docker volumes. Không chạy `docker compose down --volumes` nếu bạn muốn giữ các dữ liệu này.

App đồng bộ quyền ghi cho Apache khi khởi động. PHP sessions được lưu riêng trong Docker volume để tồn tại qua lần tạo lại container. Sau lần cập nhật đầu tiên có thể cần đăng nhập lại vì phiên cũ được lưu trong container trước đó. Image PHP có `mbstring` để các thao tác tạo và đổi tên trang hoạt động.

### Mở website bằng Cloudflare Quick Tunnel

Quick Tunnel phù hợp để demo tạm thời, không cần tài khoản Cloudflare hoặc domain riêng. URL `trycloudflare.com` được tạo ngẫu nhiên; bất kỳ ai có URL đều có thể truy cập, và URL ngừng hoạt động khi tunnel dừng.

```powershell
# Khởi động gateway và tunnel
docker compose --profile tunnel up -d cloudflared

# Xem URL do Cloudflare cấp
docker compose --profile tunnel logs -f cloudflared

# Dừng truy cập công khai, giữ app và dữ liệu chạy bình thường
docker compose --profile tunnel stop cloudflared tunnel-gateway
```

Gateway chuyển website tới PHP và `/api/chat` tới chatbot. Cổng PHP và Node chỉ bind vào `127.0.0.1` trên máy chủ; không cần mở port-forwarding trên router. Quick Tunnel là công cụ phát triển, URL thay đổi khi tạo tunnel mới và không có cam kết uptime. Không dùng cho dữ liệu thật hoặc production. Thanh toán VNPay cần callback URL HTTPS public phù hợp; URL tunnel tạm thời không phải cấu hình callback ổn định.

## Chạy local bằng XAMPP

### 1. Chuẩn bị

- Cài XAMPP có Apache, MySQL và PHP.
- Đặt thư mục dự án tại `C:\xampp\htdocs\sell-shop-SPU`.
- Khởi động Apache và MySQL; bật các extension PHP cần thiết như `mysqli`, `curl`, `gd` và `mbstring`.

### 2. Tạo database

Tạo database `salespage`, sau đó import [`install/full_schema.sql`](install/full_schema.sql) bằng phpMyAdmin hoặc MySQL client. Có thể dùng [`install/install.bat`](install/install.bat) nếu cấu hình MySQL trên máy phù hợp.

Ứng dụng mặc định kết nối `127.0.0.1:3306` bằng user `root`, mật khẩu rỗng và database `salespage`. Có thể thay các giá trị này bằng biến môi trường `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` và `DB_NAME`.

### 3. Mở ứng dụng

Truy cập <http://localhost/sell-shop-SPU/>. Cấu hình thông tin tài khoản quản trị theo môi trường database của bạn; không dùng thông tin mặc định trong môi trường public.

## Cấu hình tích hợp

### Chatbot

- Có thể cấu hình Gemini API key và URL dịch vụ tại **Admin → Cài đặt chatbot**.
- Key do trang quản trị quản lý được lưu ngoài web root và không gửi xuống trình duyệt. Node.js đọc lại cấu hình khi nhận request.
- Với môi trường phát triển độc lập, xem hướng dẫn trong [`chatbot/README.md`](chatbot/README.md). Không commit `.env` hoặc API key.

### VNPay

- Cấu hình Terminal Code, Secret Key và URL trả kết quả tại **Admin → Cài đặt VNPay** hoặc bằng biến môi trường phù hợp.
- Mặc định ứng dụng dùng VNPay sandbox; kiểm tra chính xác URL trả về và cổng ứng dụng khi chạy local.
- Khi triển khai thật, cần HTTPS và URL callback/IPN public mà VNPay có thể truy cập. Không đưa thông tin merchant hoặc secret vào source code.

### Email

Quản trị viên cấu hình Gmail SMTP tại **Admin → Cài đặt Gmail**. App Password được lưu trong tệp cấu hình bí mật ngoài web root; giới hạn quyền đọc tệp cho tài khoản dịch vụ. Email xác thực được gửi tới địa chỉ do người đăng ký nhập; Gmail cấu hình trong admin chỉ là địa chỉ gửi.

Đặt `EMAIL_VERIFICATION_REQUIRED=true` trong `.env` để bắt buộc xác thực với tài khoản thường; `false` cho phép đăng nhập ngay. Tài khoản admin không bị khóa bởi cờ xác thực email. `APP_BASE_URL` có thể được đặt rõ ràng, ví dụ `http://localhost:8000/sell-shop-SPU` hoặc domain HTTPS production; nếu bỏ trống, Compose suy ra URL từ `APP_PORT` (mặc định `8080`).

## Kiểm thử

### Chatbot

```powershell
cd chatbot
npm ci
npm test
```

### PHP và database

CI lint toàn bộ file PHP, chạy test chatbot và chạy các bài test PHP với MySQL 8.4 cùng schema riêng. Chính sách xác minh email có thể kiểm tra độc lập bằng `php tests/test_email_verification.php`. Một số bài test PHP cần database `salespage` đã nạp `install/full_schema.sql`; cấu hình kết nối qua các biến môi trường `DB_*`.

> Chỉ chạy các bài test database trên database dùng cho kiểm thử, không chạy trên dữ liệu production.

Workflow CI: [`.github/workflows/ci.yml`](.github/workflows/ci.yml).

## Cấu trúc dự án

```text
sell-shop-SPU/
├── admin/              # Bảng quản trị và Page Editor
├── chatbot/            # Node.js chatbot proxy và tests
├── controller/         # Xử lý request
├── helper/             # Tiện ích dùng chung
├── install/            # SQL schema và script setup
├── model/              # Truy cập dữ liệu, nghiệp vụ
├── public/              # CSS, JavaScript, hình ảnh và dữ liệu trang
├── template/            # Layout và giao diện dùng chung
├── tests/               # Kiểm thử PHP
├── vnpay_php/           # Tích hợp VNPay
├── Dockerfile
├── docker-compose.yml
└── run.bat
```

## Bảo mật và triển khai

- Các giá trị mặc định trong `docker-compose.yml` chỉ dành cho máy local. Thay mật khẩu database trước khi triển khai.
- Lưu Gemini key, VNPay secret và SMTP App Password trong cấu hình bảo mật ngoài web root; không commit secrets.
- Dùng HTTPS cho môi trường public; kiểm tra URL callback VNPay và giới hạn CORS chatbot theo domain triển khai.
- Sao lưu database và Docker volumes định kỳ. Kiểm tra quyền upload, quyền truy cập admin, CSRF và việc escape dữ liệu trước khi triển khai.
- Luồng thanh toán, voucher và quyền truy cập phải được xác minh ở server; không tin các giá trị tính toán từ trình duyệt.

## Tài liệu liên quan

- [Hướng dẫn chatbot](chatbot/README.md)
- [Hướng dẫn VNPay](vnpay_php/README.md)
- [Thiết lập thống kê](STATISTIC_SETUP.md)
- [Hướng dẫn Redis](redis/README.md)
- [Thiết lập Elasticsearch, Logstash và Kibana](ELK_SETUP.md)

