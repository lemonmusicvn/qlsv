<?php
require_once 'includes/init.php';
require_once 'includes/mailer.php';
require_admin();

$toi = $_SESSION['user'];   // tài khoản đang đăng nhập

// ===== XỬ LÝ FORM =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    try {
        if ($action == 'them') {
            $username = trim($_POST['username']);
            $role     = $_POST['role'];
            $ma_sv    = null_neu_rong($_POST['ma_sv']);

            // Quy tắc: admin không gắn SV, tài khoản sinh viên bắt buộc có mã SV
            if ($role == 'admin') {
                $ma_sv = null;
            } elseif ($ma_sv === null) {
                throw new Exception('Tài khoản sinh viên phải chọn mã sinh viên.');
            }

            $mat_khau = MAT_KHAU_MAC_DINH;
            q("INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES (?, ?, ?, ?, 1)",
              [$username, password_hash($mat_khau, PASSWORD_DEFAULT), $role, $ma_sv]);
            flash("Đã tạo tài khoản $username, mật khẩu: $mat_khau");
        } elseif ($action == 'reset') {
            // Đặt lại mật khẩu ngẫu nhiên và bắt đổi ở lần đăng nhập tới
            $tk = q_one("SELECT t.*, s.email FROM taikhoan t LEFT JOIN sinhvien s ON s.ma_sv = t.ma_sv WHERE t.id = ?",
                        [$_POST['id']]);
            $mat_khau = mat_khau_ngau_nhien();
            q("UPDATE taikhoan SET password = ?, doi_mat_khau = 1 WHERE id = ?",
              [password_hash($mat_khau, PASSWORD_DEFAULT), $tk['id']]);

            $msg = "Mật khẩu mới của {$tk['username']}: $mat_khau";
            if ($tk['email'] && !empty($_POST['gui_mail'])) {
                $msg .= gui_tai_khoan($tk['ma_sv'], $tk['email'], $tk['username'], $mat_khau)
                      ? ' (đã gửi qua email)'
                      : ' (gửi email thất bại)';
            }
            flash($msg);
        } elseif ($action == 'xoa') {
            if ($_POST['id'] == $toi['id']) {
                throw new Exception('Không thể tự xóa tài khoản đang đăng nhập.');
            }
            q("DELETE FROM taikhoan WHERE id = ?", [$_POST['id']]);
            flash('Đã xóa tài khoản.');
        }
    } catch (mysqli_sql_exception $ex) {
        flash(thong_bao_loi($ex), 'danger');
    } catch (Exception $ex) {
        flash($ex->getMessage(), 'danger');
    }
    redirect('taikhoan.php');
}

// ===== LẤY DỮ LIỆU =====
$ds_tk = q_all("SELECT t.*, s.ho_ten, s.email
                FROM taikhoan t LEFT JOIN sinhvien s ON s.ma_sv = t.ma_sv
                ORDER BY t.role, t.username");

// Sinh viên chưa có tài khoản (để chọn khi tạo tài khoản sinh viên)
$sv_chua_co_tk = q_all("SELECT s.ma_sv, s.ho_ten FROM sinhvien s
                        LEFT JOIN taikhoan t ON t.ma_sv = s.ma_sv
                        WHERE t.id IS NULL ORDER BY s.ma_sv");

$title = 'Tài khoản';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1>Tài khoản</h1>
        <p><?= count($ds_tk) ?> tài khoản · mật khẩu lưu dạng mã hóa, chỉ có thể đặt lại</p>
    </div>
</div>

<form method="post" class="panel mb">
    <div class="panel-t">Tạo tài khoản mới <span class="sub">Mật khẩu mặc định <b><?= MAT_KHAU_MAC_DINH ?></b>, đổi ở lần đăng nhập đầu</span></div>
    <input type="hidden" name="action" value="them">
    <div class="bar-form">
        <div class="field">
            <label>Username</label>
            <input name="username" maxlength="50" required>
        </div>
        <div class="field">
            <label>Vai trò</label>
            <select name="role">
                <option value="admin">admin</option>
                <option value="sinhvien">sinhvien</option>
            </select>
        </div>
        <div class="field grow">
            <label>Sinh viên <small>(chỉ với vai trò sinhvien)</small></label>
            <select name="ma_sv">
                <option value="">-- Không --</option>
                <?php foreach ($sv_chua_co_tk as $s): ?>
                    <option value="<?= e($s['ma_sv']) ?>"><?= e($s['ma_sv'] . ' - ' . $s['ho_ten']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field fix"><button class="btn">Tạo tài khoản</button></div>
    </div>
</form>

<div class="panel flush plain">
    <div class="scroll">
        <table class="tbl">
            <thead><tr><th>Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th>Ngày tạo</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ds_tk as $t): ?>
                <tr>
                    <td>
                        <span class="name"><?= e($t['username']) ?></span>
                        <?php if ($t['id'] == $toi['id']): ?><span class="chip tone-primary">bạn</span><?php endif; ?>
                        <div class="sub"><?= e($t['ho_ten'] ?? 'Quản trị viên') ?></div>
                    </td>
                    <td><span class="chip <?= $t['role'] == 'admin' ? 'dark' : '' ?>"><?= $t['role'] ?></span></td>
                    <td>
                        <?php if ($t['doi_mat_khau']): ?>
                            <span class="chip tone-warning">Chờ đổi mật khẩu</span>
                        <?php else: ?>
                            <span class="chip tone-success">Hoạt động</span>
                        <?php endif; ?>
                    </td>
                    <td class="small nowrap"><?= date('d/m/Y', strtotime($t['created_at'])) ?></td>
                    <td class="act">
                        <form method="post" onsubmit="return confirm('Đặt lại mật khẩu tài khoản này?')">
                            <input type="hidden" name="action" value="reset">
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                            <?php if ($t['email']): ?><input type="hidden" name="gui_mail" value="1"><?php endif; ?>
                            <button class="btn line sm">Đặt lại MK</button>
                        </form>
                        <?php if ($t['id'] != $toi['id']): ?>
                            <form method="post" onsubmit="return confirm('Xóa tài khoản này?')">
                                <input type="hidden" name="action" value="xoa">
                                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                <button class="btn gray sm">Xóa</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
