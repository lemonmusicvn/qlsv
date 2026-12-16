# Web quản lý sinh viên

Web PHP + MySQL, chạy bằng XAMPP 8.3.36 trên Windows 64-bit.

| Thành phần | Vị trí |
|---|---|
| Mã nguồn web | thư mục `web/` |
| Dữ liệu hiện tại | `qlsv_db.sql` |
| Dữ liệu mẫu ban đầu | `web/database.sql` |
| File cài XAMPP (chia 3 phần) | thư mục `installer/` |

## Cách mở trên máy chưa cài gì

### 1. Tải về
1. Đăng nhập GitHub, mở repo này.
2. Bấm **Code → Download ZIP** (khoảng 190 MB, có đủ mọi thứ).
3. Bấm chuột phải vào file ZIP → **Extract All** để giải nén toàn bộ.

### 2. Cài XAMPP
1. Vào thư mục `installer`, chạy `GHEP_FILE_CAI.bat` và đợi hiện chữ **XONG**.
2. Chạy file `xampp-windows-x64-8.3.36-0-VC16-installer.exe` vừa xuất hiện, bấm **Yes** khi Windows hỏi quyền. Nếu Windows cảnh báo, bấm **More info → Run anyway**.
3. Giữ các lựa chọn mặc định và thư mục cài `C:\xampp`, bấm **Next** đến hết.
4. Nếu báo thiếu `VCRUNTIME140.dll`, cài thêm https://aka.ms/vs/17/release/vc_redist.x64.exe rồi thử lại.

### 3. Chép web vào XAMPP
1. Chép thư mục `web` vào `C:\xampp\htdocs\`.
2. Kiểm tra phải có đúng file `C:\xampp\htdocs\web\index.php`.

### 4. Bật máy chủ
Mở `C:\xampp\xampp-control.exe`, bấm **Start** ở **Apache** và **MySQL**. Cả hai phải hiện nền xanh.
Nếu Windows Firewall hỏi, bấm **Allow access**.

### 5. Nạp dữ liệu
1. Mở http://localhost/phpmyadmin
2. Ở trang chủ (không chọn database nào), bấm tab **Import**.
3. Chọn file `qlsv_db.sql` trong thư mục vừa giải nén, kéo xuống cuối và bấm **Import** (hoặc **Go**).

File này tự tạo database `qlsv_db`. Nếu máy đã có `qlsv_db`, dữ liệu cũ sẽ bị thay thế.

### 6. Mở web
Mở http://localhost/web/

| Vai trò | Tài khoản | Mật khẩu |
|---|---|---|
| Quản trị | `admin` | `admin123` |
| Sinh viên | `SV001` đến `SV007` | `123456` (phải đổi khi đăng nhập lần đầu) |

## Lỗi thường gặp

| Hiện tượng | Cách xử lý |
|---|---|
| Apache không Start được | Cổng 80 bị chiếm. Trong Control Panel: Apache → **Config** → `httpd.conf`, đổi `Listen 80` thành `Listen 8080`, Start lại rồi mở http://localhost:8080/web/ |
| MySQL không Start được | Cổng 3306 bị chiếm, thường do đã cài MySQL khác. Tắt dịch vụ đó rồi Start lại |
| Lỗi 404 Not Found | Thư mục bị lồng. Xem lại bước 3 |
| Lỗi kết nối database | MySQL chưa bật hoặc chưa làm bước 5 |
| Gửi email báo lỗi | Bình thường: chưa điền `SMTP_USER` và `SMTP_PASS` trong `web/config.php` |

Không đưa `SMTP_PASS` thật lên GitHub.
