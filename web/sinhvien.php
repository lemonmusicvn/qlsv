<?php
require_once 'includes/init.php';
require_once 'includes/mailer.php';
require_admin();

// ===== XỬ LÝ FORM: thêm / sửa / xóa =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $ma_sv  = trim($_POST['ma_sv']);

    // Các trường của form thêm/sửa (khi xóa thì không dùng tới)
    $ho_ten    = trim($_POST['ho_ten'] ?? '');
    $ngay_sinh = null_neu_rong($_POST['ngay_sinh'] ?? '');
    $gioi_tinh = $_POST['gioi_tinh'] ?? 'Nam';
    $email     = trim($_POST['email'] ?? '');
    $so_dt     = null_neu_rong($_POST['so_dt'] ?? '');
    $dia_chi   = null_neu_rong($_POST['dia_chi'] ?? '');
    $ma_lop    = $_POST['ma_lop'] ?? '';

    try {
        if ($action == 'them') {
            // Thêm sinh viên + tạo tài khoản: dùng transaction để hoặc thành công cả 2, hoặc không lưu gì
            $conn->begin_transaction();
            q("INSERT INTO sinhvien (ma_sv, ho_ten, ngay_sinh, gioi_tinh, email, so_dt, dia_chi, ma_lop)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
              [$ma_sv, $ho_ten, $ngay_sinh, $gioi_tinh, $email, $so_dt, $dia_chi, $ma_lop]);

            // Tài khoản: username = mã SV, mật khẩu mặc định 123456, bắt đổi mật khẩu lần đầu
            $mat_khau = MAT_KHAU_MAC_DINH;
            q("INSERT INTO taikhoan (username, password, role, ma_sv, doi_mat_khau) VALUES (?, ?, 'sinhvien', ?, 1)",
              [$ma_sv, password_hash($mat_khau, PASSWORD_DEFAULT), $ma_sv]);
            $conn->commit();

            $msg = "Đã thêm sinh viên $ma_sv. Tài khoản: $ma_sv / mật khẩu: $mat_khau";
            if (!empty($_POST['gui_mail'])) {
                $msg .= gui_tai_khoan($ma_sv, $email, $ma_sv, $mat_khau)
                      ? ' (đã gửi qua email)'
                      : ' (gửi email thất bại, xem trang Gửi mail)';
            }
            flash($msg);
        } elseif ($action == 'sua') {
            q("UPDATE sinhvien SET ho_ten = ?, ngay_sinh = ?, gioi_tinh = ?, email = ?, so_dt = ?, dia_chi = ?, ma_lop = ?
               WHERE ma_sv = ?",
              [$ho_ten, $ngay_sinh, $gioi_tinh, $email, $so_dt, $dia_chi, $ma_lop, $ma_sv]);
            flash("Đã cập nhật sinh viên $ma_sv.");
        } elseif ($action == 'xoa') {
            // ON DELETE CASCADE: điểm, tài khoản, log mail của SV cũng bị xóa theo
            q("DELETE FROM sinhvien WHERE ma_sv = ?", [$ma_sv]);
            flash("Đã xóa sinh viên $ma_sv.");
        }
    } catch (mysqli_sql_exception $ex) {
        $conn->rollback();
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect('sinhvien.php');
}

// ===== LẤY DỮ LIỆU ĐỂ HIỂN THỊ =====
$ds_lop = q_all("SELECT ma_lop, ten_lop FROM lop ORDER BY ma_lop");

// Trang này có 2 chế độ: hiện FORM (khi ?them hoặc ?sua=...) hoặc hiện DANH SÁCH
$hien_form = isset($_GET['them']) || isset($_GET['sua']);
$sua = null;
if (isset($_GET['sua'])) {
    $sua = q_one("SELECT * FROM sinhvien WHERE ma_sv = ?", [$_GET['sua']]);
}

// Tìm kiếm + lọc: ghép thêm điều kiện WHERE tùy theo người dùng nhập gì
$tu_khoa = trim($_GET['tu_khoa'] ?? '');
$loc_lop = $_GET['ma_lop'] ?? '';

$sql = "SELECT s.*, l.ten_lop FROM sinhvien s JOIN lop l ON l.ma_lop = s.ma_lop WHERE 1 = 1";
$params = [];
if ($tu_khoa != '') {
    $sql .= " AND (s.ma_sv LIKE ? OR s.ho_ten LIKE ? OR s.email LIKE ?)";
    $params[] = "%$tu_khoa%";
    $params[] = "%$tu_khoa%";
    $params[] = "%$tu_khoa%";
}
if ($loc_lop != '') {
    $sql .= " AND s.ma_lop = ?";
    $params[] = $loc_lop;
}
$sql .= " ORDER BY s.ma_sv";
$ds_sv = q_all($sql, $params);

$title = 'Quản lý sinh viên';
include 'includes/header.php';
?>

<?php if ($hien_form): ?>
<!-- ========== FORM THÊM / SỬA ========== -->
<div class="head">
    <div>
        <h1><?= $sua ? 'Sửa thông tin sinh viên' : 'Thêm sinh viên mới' ?></h1>
        <p><?= $sua ? e($sua['ma_sv'] . ' · ' . $sua['ho_ten']) : 'Tài khoản đăng nhập được tạo tự động, mật khẩu mặc định ' . MAT_KHAU_MAC_DINH ?></p>
    </div>
    <a href="sinhvien.php" class="btn gray">← Danh sách</a>
</div>

<form method="post" class="panel" style="max-width: 760px">
    <input type="hidden" name="action" value="<?= $sua ? 'sua' : 'them' ?>">

    <fieldset>
        <legend>Thông tin cá nhân</legend>
        <div class="grid3">
            <div class="field">
                <label>Mã sinh viên</label>
                <input name="ma_sv" maxlength="10" required placeholder="VD: SV008" value="<?= e($sua['ma_sv'] ?? '') ?>" <?= $sua ? 'readonly' : '' ?>>
            </div>
            <div class="field span2">
                <label>Họ tên</label>
                <input name="ho_ten" maxlength="100" required value="<?= e($sua['ho_ten'] ?? '') ?>">
            </div>
        </div>
        <div class="grid3">
            <div class="field">
                <label>Ngày sinh</label>
                <input type="date" name="ngay_sinh" value="<?= e($sua['ngay_sinh'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Giới tính</label>
                <select name="gioi_tinh">
                    <?php foreach (['Nam', 'Nữ', 'Khác'] as $gt): ?>
                        <option <?= ($sua['gioi_tinh'] ?? '') == $gt ? 'selected' : '' ?>><?= $gt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Lớp</label>
                <select name="ma_lop" required>
                    <option value="">-- Chọn lớp --</option>
                    <?php foreach ($ds_lop as $l): ?>
                        <option value="<?= e($l['ma_lop']) ?>" <?= ($sua['ma_lop'] ?? '') == $l['ma_lop'] ? 'selected' : '' ?>><?= e($l['ma_lop'] . ' - ' . $l['ten_lop']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </fieldset>

    <fieldset>
        <legend>Liên hệ</legend>
        <div class="grid2">
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" maxlength="100" required value="<?= e($sua['email'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Số điện thoại</label>
                <input name="so_dt" maxlength="15" value="<?= e($sua['so_dt'] ?? '') ?>">
            </div>
        </div>
        <div class="field">
            <label>Địa chỉ</label>
            <input name="dia_chi" maxlength="200" value="<?= e($sua['dia_chi'] ?? '') ?>">
        </div>
        <?php if (!$sua): ?>
            <label class="check"><input type="checkbox" name="gui_mail" value="1"> Gửi thông tin tài khoản qua email cho sinh viên</label>
        <?php endif; ?>
    </fieldset>

    <button class="btn"><?= $sua ? 'Cập nhật' : 'Thêm sinh viên' ?></button>
    <a href="sinhvien.php" class="btn gray">Hủy</a>
</form>

<?php else: ?>
<!-- ========== DANH SÁCH ========== -->
<div class="head">
    <div>
        <h1>Sinh viên</h1>
        <p>Tìm thấy <?= count($ds_sv) ?> sinh viên</p>
    </div>
    <a href="sinhvien.php?them=1" class="btn">+ Thêm sinh viên</a>
</div>

<form method="get" class="panel plain mb">
    <div class="bar-form">
        <div class="field grow">
            <label>Tìm kiếm</label>
            <input name="tu_khoa" placeholder="Mã, họ tên hoặc email..." value="<?= e($tu_khoa) ?>">
        </div>
        <div class="field">
            <label>Lớp</label>
            <select name="ma_lop">
                <option value="">Tất cả lớp</option>
                <?php foreach ($ds_lop as $l): ?>
                    <option value="<?= e($l['ma_lop']) ?>" <?= $loc_lop == $l['ma_lop'] ? 'selected' : '' ?>><?= e($l['ma_lop']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field fix">
            <button class="btn">Lọc</button>
            <?php if ($tu_khoa != '' || $loc_lop != ''): ?><a href="sinhvien.php" class="btn gray">Xóa lọc</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="panel flush plain">
    <div class="scroll">
        <table class="tbl">
            <thead><tr><th>Mã SV</th><th>Họ tên</th><th>Ngày sinh</th><th>Giới tính</th><th>Email / SĐT</th><th>Lớp</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ds_sv as $s): ?>
                <tr>
                    <td><span class="id"><?= e($s['ma_sv']) ?></span></td>
                    <td class="name"><?= e($s['ho_ten']) ?></td>
                    <td><?= $s['ngay_sinh'] ? date('d/m/Y', strtotime($s['ngay_sinh'])) : '<span class="mute">—</span>' ?></td>
                    <td><?= e($s['gioi_tinh']) ?></td>
                    <td><?= e($s['email']) ?><?php if ($s['so_dt']): ?><div class="sub"><?= e($s['so_dt']) ?></div><?php endif; ?></td>
                    <td><span class="chip"><?= e($s['ma_lop']) ?></span></td>
                    <td class="act">
                        <a href="sv.php?ma_sv=<?= urlencode($s['ma_sv']) ?>" class="btn line sm">Bảng điểm</a>
                        <a href="sinhvien.php?sua=<?= urlencode($s['ma_sv']) ?>" class="btn line sm">Sửa</a>
                        <form method="post" onsubmit="return confirm('Xóa sinh viên này? Điểm và tài khoản của sinh viên cũng bị xóa.')">
                            <input type="hidden" name="action" value="xoa">
                            <input type="hidden" name="ma_sv" value="<?= e($s['ma_sv']) ?>">
                            <button class="btn gray sm">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ds_sv): ?>
                <tr><td colspan="7" class="empty">Không tìm thấy sinh viên nào</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
