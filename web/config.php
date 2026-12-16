<?php
// ===== Kết nối MySQL (XAMPP mặc định: root, không mật khẩu) =====
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'qlsv_db');

// ===== Gửi mail qua Gmail SMTP =====
// SMTP_PASS là "Mật khẩu ứng dụng" (App Password) 16 ký tự của Gmail,
// KHÔNG phải mật khẩu đăng nhập Gmail. Để trống thì mail sẽ báo lỗi và vẫn ghi log.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_USER', '');          // vd: tenban@gmail.com
define('SMTP_PASS', '');
define('SMTP_FROM_NAME', 'Phòng Đào tạo');

// Điểm tổng >= DIEM_DAT thì môn được tính là đạt (thang 10)
define('DIEM_DAT', 4.0);
