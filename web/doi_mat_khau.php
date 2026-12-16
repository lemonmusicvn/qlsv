<?php
require_once 'includes/init.php';
require_login();

$u = $_SESSION['user'];
$loi = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cu       = $_POST['mat_khau_cu'];
    $moi      = $_POST['mat_khau_moi'];
    $nhap_lai = $_POST['nhap_lai'];

    $tk = q_one("SELECT password FROM taikhoan WHERE id = ?", [$u['id']]);

    if (!password_verify($cu, $tk['password'])) {
        $loi = 'Mật khẩu hiện tại không đúng.';
    } elseif (strlen($moi) < 6) {
        $loi = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    } elseif ($moi != $nhap_lai) {
        $loi = 'Nhập lại mật khẩu không khớp.';
    } elseif ($moi == $cu) {
        $loi = 'Mật khẩu mới phải khác mật khẩu cũ.';
    } else {
        q("UPDATE taikhoan SET password = ?, doi_mat_khau = 0 WHERE id = ?",
          [password_hash($moi, PASSWORD_DEFAULT), $u['id']]);
        $_SESSION['user']['doi_mat_khau'] = 0;
        flash('Đổi mật khẩu thành công.');
        redirect('index.php');
    }
}

$title = 'Đổi mật khẩu';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1>Đổi mật khẩu</h1>
        <p>Mật khẩu mới tối thiểu 6 ký tự.</p>
    </div>
</div>

<div style="max-width: 440px">
    <?php if ($u['doi_mat_khau']): ?>
        <div class="notice warning">Đây là lần đăng nhập đầu tiên, bạn cần đổi mật khẩu trước khi sử dụng hệ thống.</div>
    <?php endif; ?>
    <?php if ($loi): ?>
        <div class="notice danger"><?= e($loi) ?></div>
    <?php endif; ?>

    <form method="post" class="panel">
        <div class="field">
            <label>Mật khẩu hiện tại</label>
            <input type="password" name="mat_khau_cu" required>
        </div>
        <div class="field">
            <label>Mật khẩu mới</label>
            <input type="password" name="mat_khau_moi" required minlength="6">
        </div>
        <div class="field">
            <label>Nhập lại mật khẩu mới</label>
            <input type="password" name="nhap_lai" required minlength="6">
        </div>
        <button class="btn block">Lưu mật khẩu</button>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
