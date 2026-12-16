<?php
require_once 'includes/init.php';

// Đã đăng nhập rồi thì vào thẳng trang chủ
if (!empty($_SESSION['user'])) {
    redirect('index.php');
}

$loi = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tk = q_one("SELECT * FROM taikhoan WHERE username = ?", [trim($_POST['username'])]);

    // password_verify so mật khẩu nhập vào với chuỗi hash lưu trong CSDL
    if ($tk && password_verify($_POST['password'], $tk['password'])) {
        session_regenerate_id(true);     // chống tấn công cố định session
        unset($tk['password']);          // không lưu hash vào session
        $_SESSION['user'] = $tk;
        redirect('index.php');
    }
    $loi = 'Sai tên đăng nhập hoặc mật khẩu.';
}

$title = 'Đăng nhập';
$an_menu = true;
include 'includes/header.php';
?>

<div class="login-page">
    <div class="login-box">
        <h1>Đăng nhập</h1>
        <p class="mute mb">Hệ thống quản lý sinh viên</p>

        <?php if ($loi): ?>
            <div class="notice danger"><?= e($loi) ?></div>
        <?php endif; ?>

        <form method="post" class="panel">
            <div class="field">
                <label for="username">Tên đăng nhập</label>
                <input type="text" name="username" id="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="password">Mật khẩu</label>
                <div class="pw-wrap">
                    <input type="password" name="password" id="password" required>
                    <button type="button" id="hien-mk">Hiện</button>
                </div>
            </div>
            <button class="btn block lg">Vào hệ thống</button>
        </form>
    </div>
</div>

<script>
    // Bấm "Hiện" / "Ẩn" để xem mật khẩu đang gõ
    document.getElementById('hien-mk').onclick = function () {
        var o = document.getElementById('password');
        o.type = o.type === 'password' ? 'text' : 'password';
        this.textContent = o.type === 'password' ? 'Hiện' : 'Ẩn';
    };
</script>

<?php include 'includes/footer.php'; ?>
