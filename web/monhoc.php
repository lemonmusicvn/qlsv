<?php
require_once 'includes/init.php';
require_admin();

// ===== XỬ LÝ FORM: thêm / sửa / xóa =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    $ma_mh  = trim($_POST['ma_mh']);

    try {
        if ($action == 'them') {
            q("INSERT INTO mon_hoc (ma_mh, ten_mh, so_tin_chi) VALUES (?, ?, ?)",
              [$ma_mh, trim($_POST['ten_mh']), $_POST['so_tin_chi']]);
            flash("Đã thêm môn $ma_mh.");
        } elseif ($action == 'sua') {
            q("UPDATE mon_hoc SET ten_mh = ?, so_tin_chi = ? WHERE ma_mh = ?",
              [trim($_POST['ten_mh']), $_POST['so_tin_chi'], $ma_mh]);
            flash("Đã cập nhật môn $ma_mh.");
        } elseif ($action == 'xoa') {
            // Khóa ngoại RESTRICT: môn đã có điểm sẽ báo lỗi 1451
            q("DELETE FROM mon_hoc WHERE ma_mh = ?", [$ma_mh]);
            flash("Đã xóa môn $ma_mh.");
        }
    } catch (mysqli_sql_exception $ex) {
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect('monhoc.php');
}

// ===== LẤY DỮ LIỆU ĐỂ HIỂN THỊ =====
$sua = null;
if (isset($_GET['sua'])) {
    $sua = q_one("SELECT * FROM mon_hoc WHERE ma_mh = ?", [$_GET['sua']]);
}

$ds_mon = q_all("SELECT m.*, COUNT(d.id) AS so_luot_hoc
                 FROM mon_hoc m LEFT JOIN diem d ON d.ma_mh = m.ma_mh
                 GROUP BY m.ma_mh, m.ten_mh, m.so_tin_chi
                 ORDER BY m.ma_mh");

$title = 'Quản lý môn học';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1>Môn học</h1>
        <p><?= count($ds_mon) ?> môn · không xóa được môn đã có điểm</p>
    </div>
</div>

<!-- Form nằm ngang phía trên bảng -->
<form method="post" class="panel mb">
    <div class="panel-t"><?= $sua ? 'Sửa môn ' . e($sua['ma_mh']) : 'Thêm môn học mới' ?></div>
    <input type="hidden" name="action" value="<?= $sua ? 'sua' : 'them' ?>">
    <div class="bar-form">
        <div class="field fix" style="width: 130px">
            <label>Mã môn</label>
            <input name="ma_mh" maxlength="10" required placeholder="VD: OOP" value="<?= e($sua['ma_mh'] ?? '') ?>" <?= $sua ? 'readonly' : '' ?>>
        </div>
        <div class="field grow">
            <label>Tên môn</label>
            <input name="ten_mh" maxlength="100" required value="<?= e($sua['ten_mh'] ?? '') ?>">
        </div>
        <div class="field fix" style="width: 110px">
            <label>Số tín chỉ</label>
            <input type="number" name="so_tin_chi" min="1" max="10" required value="<?= e($sua['so_tin_chi'] ?? 3) ?>">
        </div>
        <div class="field fix">
            <button class="btn"><?= $sua ? 'Cập nhật' : 'Thêm môn' ?></button>
            <?php if ($sua): ?><a href="monhoc.php" class="btn gray">Hủy</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="panel flush plain">
    <div class="scroll">
        <table class="tbl">
            <thead><tr><th>Mã</th><th>Tên môn học</th><th class="c">Tín chỉ</th><th class="c">Lượt học</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ds_mon as $m): ?>
                <tr class="<?= ($sua['ma_mh'] ?? '') == $m['ma_mh'] ? 'hl' : '' ?>">
                    <td><span class="id"><?= e($m['ma_mh']) ?></span></td>
                    <td class="name"><?= e($m['ten_mh']) ?></td>
                    <td class="c"><?= $m['so_tin_chi'] ?></td>
                    <td class="c"><?= $m['so_luot_hoc'] ?></td>
                    <td class="act">
                        <a href="monhoc.php?sua=<?= urlencode($m['ma_mh']) ?>" class="btn line sm">Sửa</a>
                        <form method="post" onsubmit="return confirm('Xóa môn học này?')">
                            <input type="hidden" name="action" value="xoa">
                            <input type="hidden" name="ma_mh" value="<?= e($m['ma_mh']) ?>">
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
