<?php
// Phần đầu trang: nạp CSS, thanh menu ngang, thông báo flash.
// Trang gọi file này có thể đặt $title trước khi include; đặt $an_menu = true để ẩn menu (trang đăng nhập).
$u = $_SESSION['user'] ?? null;
$trang_hien_tai = basename($_SERVER['PHP_SELF']);

// Menu: file => tên hiển thị
$menu_admin = [
    'index.php'    => 'Tổng quan',
    'sinhvien.php' => 'Sinh viên',
    'lop.php'      => 'Lớp',
    'monhoc.php'   => 'Môn học',
    'diem.php'     => 'Nhập điểm',
    'email.php'    => 'Gửi mail',
    'taikhoan.php' => 'Tài khoản',
];
$menu_sv = ['sv.php' => 'Hồ sơ & bảng điểm'];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Quản lý sinh viên') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>

<?php if ($u && empty($an_menu)): ?>
<header class="topbar">
    <div class="wrap in">
        <a class="brand" href="index.php"><b>SV</b>Manager</a>
        <!-- Nút ☰ trên điện thoại: checkbox + label, không cần JavaScript -->
        <input type="checkbox" id="nav-toggle">
        <label for="nav-toggle" class="burger">☰ Menu</label>
        <nav class="menu">
            <?php foreach (($u['role'] == 'admin' ? $menu_admin : $menu_sv) as $file => $ten): ?>
                <a href="<?= $file ?>" class="<?= $file == $trang_hien_tai ? 'on' : '' ?>"><?= $ten ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="me">
            <span class="who"><?= e($u['username']) ?></span>
            <span class="chip <?= $u['role'] == 'admin' ? 'dark' : '' ?>"><?= $u['role'] ?></span>
            <a href="doi_mat_khau.php">Đổi mật khẩu</a>
            <a href="logout.php">Đăng xuất</a>
        </div>
    </div>
</header>
<?php endif; ?>

<main class="wrap">
<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; ?>
    <div class="notice <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
