# Sell-Shop-SPU — Hệ thống bán hàng (Project README)

Tài liệu này mô tả kiến trúc, lý thuyết, cách cài đặt và vận hành dự án Sell-Shop-SPU (PHP + MySQL). Hướng dẫn phù hợp cho môi trường phát triển local (XAMPP/WAMP) và staging.

## Mục tiêu hệ thống
- Trang bán hàng đơn giản: danh sách sản phẩm, giỏ hàng, wishlist, voucher, thanh toán (VNPAY), bảng quản trị cơ bản.
- Thiết kế không dùng framework nặng — dễ đọc, mở rộng nhanh cho mục đích học tập và thử nghiệm.

## Kiến trúc & luồng dữ liệu (high level)

- Trình duyệt (Client)
  - UI HTML/PHP (trong `template/`) + CSS/JS từ `public/`.
  - Thực hiện các thao tác: thêm/xóa giỏ hàng (AJAX), đăng nhập, áp voucher, gọi trang thanh toán.
- Webserver (PHP)
  - Controllers (`controller/`) nhận request từ client, xử lý logic nghiệp vụ, gọi các model.
  - Models (`model/`) truy xuất MySQL thông qua `model/m_database.php`.
  - Templates (`template/`) render HTML, bao gồm component như header/footer. Chatbot UI nằm trong `template/chatBubble.php`.
- Database (MySQL)
  - Lưu sản phẩm, khách hàng, đơn hàng, voucher, wishlist, các bảng liên quan.
- External services
  - VNPAY (thanh toán) — các file trong `vnpay_php/` xử lý redirect/notify.
  - Chatbot proxy (Node) — `chatbot/` (tùy chọn) để gọi model AI an toàn.
  - Gmail SMTP — quản trị viên cấu hình Gmail App Password tại Admin → Cài đặt Gmail; thông tin bí mật lưu ngoài web root.

Luồng đơn hàng ngắn gọn: Client → `controller/c_thanhToan.php` (tính toán server-side) → tạo hoá đơn vào DB → nếu trả VNPAY thì redirect/confirm.

## Lý thuyết & quyết định thiết kế
- Server-side authoritative: tất cả tính toán quan trọng (tổng tiền, phí ship, voucher) PHẢI được tính trên server, không tin dữ liệu từ client.
- Hạn chế SQL injection: hiện code dùng chuỗi SQL ở một số nơi — cần chuyển sang prepared statements `mysqli_prepare` trong `model/*`.
- XSS: escape mọi dữ liệu user-driven trước khi echo ra HTML (use `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')`).
- Uploads: lưu file an toàn, validate MIME, không cho thực thi mã upload.

## Thư mục chính
- `controller/` — các script xử lý request (ví dụ `c_thanhToan.php`, `c_signUp.php`)
- `model/` — truy vấn DB và logic dữ liệu
- `template/` — layout và component (header/footer/chat bubble)
- `public/` — `CSS/`, `JS/`, `image/`
- `vnpay_php/` — tích hợp VNPAY
- `install/` — các script SQL và `install.bat`

## Cài đặt (Windows/XAMPP)

1) Chuẩn bị môi trường
   - Cài XAMPP (Apache + MySQL + PHP). Khởi chạy Apache và MySQL.
   - Đặt project vào `c:\xampp\htdocs\sell-shop-SPU`.

2) Cài Database tự động (script)
   - Mở `install/install.bat` (Windows) và chạy nó. Script sẽ import các file SQL cần thiết.
   - Nếu muốn chạy thủ công: import `install/full_schema.sql` hoặc `install/create_db.sql` bằng phpMyAdmin hoặc MySQL client.

3) Cấu hình kết nối DB
   - Mở file `model/m_database.php` và kiểm tra cấu hình host/user/password/dbName. Mặc định local là `127.0.0.1`, `root`, `""`; dùng IP loopback để tránh chậm phân giải `localhost` trên Windows.

4) Cấu hình VNPAY (nếu dùng)
   - Quản trị viên nhập Terminal Code và Secret Key tại **Admin → Cài đặt VNPay**. Giá trị được lưu ngoài web root, không hiển thị lại trong trình duyệt hoặc source code. Nếu không lưu trong admin, PHP vẫn có thể đọc `VNPAY_TMN_CODE` và `VNPAY_HASH_SECRET` từ environment.
   - Endpoint Sandbox mặc định là `https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html` (có thể đặt qua `VNPAY_PAYMENT_URL`). Luồng PAY dùng API `2.1.0`.
   - Khi chạy local tại cổng 8000, URL trả về mặc định là `http://127.0.0.1:8000/sell-shop-SPU/vnpay_php/vnpay_return.php`; đặt `VNPAY_RETURN_URL` khi deploy sang domain khác. VNPay phải cho phép URL trả về đó. IPN là GET server-to-server, nên cần URL public HTTPS nếu muốn dùng IPN.
   - Có thể đặt `VNPAY_SECRET_FILE` thành đường dẫn tuyệt đối, bền vững và ngoài web root. Không đưa mã merchant/secret thật vào Git hoặc chat.

5) (Tùy chọn) Chatbot proxy
   - Nếu bạn muốn bật chatbot, vào folder `chatbot/`, chỉnh `.env` (set `GEMINI_MODEL` và tùy chọn `GEMINI_API_KEY` dự phòng), chạy `npm install` rồi `node server.js`.
   - Quản trị viên cấu hình URL `/api/chat`, `/api/history` và nhập/thay/xóa Gemini API key trong **Admin → Cài đặt chatbot**. Key được lưu ngoài thư mục web, không gửi xuống trình duyệt; dịch vụ Node.js đọc key đã lưu mà không cần khởi động lại.
   - PHP và Node.js mặc định dùng chung tệp trong thư mục tạm hệ thống. Khi deploy, nên đặt cùng đường dẫn tuyệt đối `CHATBOT_SECRET_FILE` ở vị trí bền vững ngoài web root cho cả hai dịch vụ; giới hạn quyền đọc tệp/thư mục cho đúng tài khoản hoặc nhóm dịch vụ.

6) Mở site
   - Truy cập `http://localhost/sell-shop-SPU/` trong trình duyệt.

## `install/install.bat` (mô tả)
- Script này thực thi lệnh MySQL import cho các file SQL trong `install/`. Trước khi chạy, điều chỉnh thông tin kết nối (user/password) nếu không dùng root không password.
- Nếu script không chạy (quyền admin), bạn có thể import SQL bằng phpMyAdmin.

## Các lệnh hữu ích
- Import SQL thủ công:
```powershell
mysql -u root -p < install\\full_schema.sql
```
- Chạy server Node chatbot (nếu dùng):
```bash
cd chatbot
npm install
node server.js
```

## Chạy bằng Docker trên Windows
- Cài và khởi động Docker Desktop, sau đó chạy `run.bat` ở thư mục gốc dự án.
- Lần chạy đầu sẽ build PHP/Apache và chatbot, khởi động MySQL rồi nạp `install/full_schema.sql` vào database trống.
- Script tự chọn cổng trống trong khoảng `8080–8090` cho website; chatbot luôn dùng cổng `3000`. Có thể đặt `APP_PORT` trước khi chạy để chọn cổng website. `run.bat` cập nhật URL chatbot localhost về cổng `3000`. Mở các URL được in ra khi script hoàn tất.
- Dữ liệu MySQL, ảnh tải lên, dữ liệu trang và khóa cấu hình admin được giữ trong Docker volumes; `docker compose down` chỉ dừng/xóa container, không xóa dữ liệu. Không dùng `docker compose down --volumes` nếu muốn giữ dữ liệu.
- Khi app khởi động, quyền ghi trên volume dữ liệu Page Editor, ảnh tải lên và phiên đăng nhập được đồng bộ cho Apache. Phiên PHP được lưu trong Docker volume để không bị mất khi container được tạo lại; đăng nhập lại một lần sau lần cập nhật đầu tiên. Image PHP cũng cài `mbstring` để tạo và đổi tên trang hoạt động.
- Chatbot cần Gemini API key được cấu hình trong trang admin. Các giá trị MySQL mặc định trong compose chỉ dành cho máy local, không dùng khi triển khai public/production.

## Kiểm tra an ninh cơ bản (check-list)
- Chuyển query nhạy cảm sang prepared statements (`mysqli_prepare`).
- Thực hiện `htmlspecialchars()` khi echo các giá trị từ user.
- Thêm CSRF token cho form admin và endpoint thay đổi dữ liệu.
- Kiểm tra upload path và disable PHP execution trong thư mục upload.

## Triển khai & vận hành
- Không commit file cấu hình chứa mật khẩu hoặc key.
- Thiết lập backup DB định kỳ.
- Giới hạn quyền DB của tài khoản ứng dụng (không dùng root cho ứng dụng production).

## Test & Dev notes
- Có một số file test trong `tests/` (ví dụ `test_wishlist_model_only.php`) — dùng để kiểm tra model wishlist độc lập.
- Logs DB được ghi trong `logs/` — kiểm tra khi gặp lỗi SQL.

## CI/CD
- GitHub Actions chạy khi push lên `main`, mở pull request hoặc chạy thủ công. CI lint toàn bộ PHP, chạy unit/API tests của chatbot và kiểm thử secret, voucher, wishlist, VNPay trên MySQL service dùng riêng cho workflow.
- Chạy chatbot tests tại máy local: `cd chatbot` rồi `npm test`.
- Chạy PHP tests cần MySQL cục bộ với database `salespage` đã nạp `install/full_schema.sql`; có thể đặt `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` để chọn database test. Không chạy các test database vào database production.
- Workflow chỉ chạy kiểm thử, không tự deploy hoặc áp dụng database migration; các bài test không gửi email, gọi Gemini hay thực hiện thanh toán thật. Sao lưu database trước khi thay đổi schema trên môi trường production.

---



