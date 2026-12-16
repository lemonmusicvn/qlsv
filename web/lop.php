<?php
require_once 'includes/init.php';
require_admin();

// ===== XỬ LÝ FORM: thêm / sửa / xóa =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $ma_lop = trim($_POST['ma_lop']);

    try {
        if ($action == 'them') {
            q("INSERT INTO lop (ma_lop, ten_lop, nganh, nam_nhap_hoc) VALUES (?, ?, ?, ?)",
              [$ma_lop, trim($_POST['ten_lop']), trim($_POST['nganh']), $_POST['nam_nhap_hoc']]);
            flash("Đã thêm lớp $ma_lop.");
        } elseif ($action == 'sua') {
            q("UPDATE lop SET ten_lop = ?, nganh = ?, nam_nhap_hoc = ? WHERE ma_lop = ?",
              [trim($_POST['ten_lop']), trim($_POST['nganh']), $_POST['nam_nhap_hoc'], $ma_lop]);
            flash("Đã cập nhật lớp $ma_lop.");
        } elseif ($action == 'xoa') {
            // Khóa ngoại RESTRICT: lớp còn sinh viên sẽ báo lỗi 1451
            q("DELETE FROM lop WHERE ma_lop = ?", [$ma_lop]);
            flash("Đã xóa lớp $ma_lop.");
        }
    } catch (mysqli_sql_exception $ex) {
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect('lop.php');
}

// ===== LẤY DỮ LIỆU ĐỂ HIỂN THỊ =====
// Đang sửa lớp nào? (lop.php?sua=CNTT01)
$sua = null;
if (isset($_GET['sua'])) {
    $sua = q_one("SELECT * FROM lop WHERE ma_lop = ?", [$_GET['sua']]);
}

$ds_lop = q_all("SELECT l.*, COUNT(s.ma_sv) AS si_so
                 FROM lop l LEFT JOIN sinhvien s ON s.ma_lop = l.ma_lop
                 GROUP BY l.ma_lop, l.ten_lop, l.nganh, l.nam_nhap_hoc
                 ORDER BY l.ma_lop");

$title = 'Quản lý lớp';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1>Lớp học</h1>
        <p><?= count($ds_lop) ?> lớp · không xóa được lớp còn sinh viên</p>
    </div>
</div>

<form method="post" class="panel mb">
    <div class="panel-t"><?= $sua ? 'Sửa lớp ' . e($sua['ma_lop']) : 'Thêm lớp mới' ?></div>
    <input type="hidden" name="action" value="<?= $sua ? 'sua' : 'them' ?>">
    <div class="bar-form">
        <div class="field fix" style="width: 130px">
            <label>Mã lớp</label>
            <input name="ma_lop" maxlength="10" required placeholder="VD: CNTT03" value="<?= e($sua['ma_lop'] ?? '') ?>" <?= $sua ? 'readonly' : '' ?>>
        </div>
        <div class="field grow">
            <label>Tên lớp</label>
            <input name="ten_lop" maxlength="100" required value="<?= e($sua['ten_lop'] ?? '') ?>">
        </div>
        <div class="field grow">
            <label>Ngành</label>
            <input name="nganh" maxlength="100" required value="<?= e($sua['nganh'] ?? '') ?>">
        </div>
        <div class="field fix" style="width: 120px">
            <label>Năm nhập học</label>
            <input type="number" name="nam_nhap_hoc" min="2000" max="2100" required value="<?= e($sua['nam_nhap_hoc'] ?? date('Y')) ?>">
        </div>
        <div class="field fix">
            <button class="btn"><?= $sua ? 'Cập nhật' : 'Thêm lớp' ?></button>
            <?php if ($sua): ?><a href="lop.php" class="btn gray">Hủy</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="panel flush plain">
    <div class="scroll">
        <table class="tbl">
            <thead><tr><th>Mã lớp</th><th>Tên lớp</th><th>Ngành</th><th class="c">Năm NH</th><th class="c">Sĩ số</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ds_lop as $l): ?>
                <tr class="<?= ($sua['ma_lop'] ?? '') == $l['ma_lop'] ? 'hl' : '' ?>">
                    <td><span class="id"><?= e($l['ma_lop']) ?></span></td>
                    <td class="name"><?= e($l['ten_lop']) ?></td>
                    <td><?= e($l['nganh']) ?></td>
                    <td class="c"><?= e($l['nam_nhap_hoc']) ?></td>
                    <td class="c"><a href="sinhvien.php?ma_lop=<?= urlencode($l['ma_lop']) ?>" class="chip tone-primary"><?= $l['si_so'] ?> sv</a></td>
                    <td class="act">
                        <a href="lop.php?sua=<?= urlencode($l['ma_lop']) ?>" class="btn line sm">Sửa</a>
                        <form method="post" onsubmit="return confirm('Xóa lớp này?')">
                            <input type="hidden" name="action" value="xoa">
                            <input type="hidden" name="ma_lop" value="<?= e($l['ma_lop']) ?>">
                            <button class="btn gray sm">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
