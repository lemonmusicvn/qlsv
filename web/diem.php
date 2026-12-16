<?php
require_once 'includes/init.php';
require_admin();

// Ba điều kiện để mở bảng nhập điểm: lớp + môn + học kỳ (nhận từ URL)
$ma_lop = $_GET['ma_lop'] ?? '';
$ma_mh  = $_GET['ma_mh'] ?? '';
$hoc_ky = trim($_GET['hoc_ky'] ?? '');
$url_quay_lai = 'diem.php?' . http_build_query(['ma_lop' => $ma_lop, 'ma_mh' => $ma_mh, 'hoc_ky' => $hoc_ky]);

// ===== LƯU ĐIỂM CẢ LỚP =====
// Form gửi lên 3 mảng: cc[ma_sv], gk[ma_sv], ck[ma_sv]
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $conn->begin_transaction();
        foreach ($_POST['cc'] ?? [] as $ma_sv => $cc) {
            $cc = null_neu_rong($cc);
            $gk = null_neu_rong($_POST['gk'][$ma_sv]);
            $ck = null_neu_rong($_POST['ck'][$ma_sv]);

            if ($cc === null && $gk === null && $ck === null) {
                // Để trống cả 3 ô -> xóa điểm (nếu có)
                q("DELETE FROM diem WHERE ma_sv = ? AND ma_mh = ? AND hoc_ky = ?", [$ma_sv, $ma_mh, $hoc_ky]);
            } else {
                // Chưa có thì thêm, đã có (trùng UNIQUE ma_sv+ma_mh+hoc_ky) thì cập nhật
                q("INSERT INTO diem (ma_sv, ma_mh, hoc_ky, diem_chuyen_can, diem_giua_ky, diem_cuoi_ky)
                   VALUES (?, ?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE
                       diem_chuyen_can = VALUES(diem_chuyen_can),
                       diem_giua_ky    = VALUES(diem_giua_ky),
                       diem_cuoi_ky    = VALUES(diem_cuoi_ky)",
                  [$ma_sv, $ma_mh, $hoc_ky, $cc, $gk, $ck]);
            }
        }
        $conn->commit();
        flash('Đã lưu điểm.');
    } catch (mysqli_sql_exception $ex) {
        $conn->rollback();
        flash(thong_bao_loi($ex), 'danger');
    }
    redirect($url_quay_lai);
}

// ===== LẤY DỮ LIỆU =====
$ds_lop    = q_all("SELECT ma_lop, ten_lop FROM lop ORDER BY ma_lop");
$ds_mon    = q_all("SELECT ma_mh, ten_mh FROM mon_hoc ORDER BY ma_mh");
$ds_hoc_ky = q_all("SELECT DISTINCT hoc_ky FROM diem ORDER BY hoc_ky DESC");   // gợi ý học kỳ đã có

// Đủ 3 điều kiện thì lấy danh sách SV của lớp kèm điểm môn đó (LEFT JOIN: SV chưa có điểm vẫn hiện)
$ds_sv = [];
if ($ma_lop && $ma_mh && $hoc_ky) {
    $ds_sv = q_all("SELECT s.ma_sv, s.ho_ten, d.diem_chuyen_can, d.diem_giua_ky, d.diem_cuoi_ky, d.diem_tong
                    FROM sinhvien s
                    LEFT JOIN diem d ON d.ma_sv = s.ma_sv AND d.ma_mh = ? AND d.hoc_ky = ?
                    WHERE s.ma_lop = ?
                    ORDER BY s.ma_sv", [$ma_mh, $hoc_ky, $ma_lop]);
}

// Thống kê nhanh của bảng điểm đang xem
$so_co_diem = 0;
$so_dat = 0;
foreach ($ds_sv as $s) {
    if ($s['diem_tong'] !== null) {
        $so_co_diem++;
        if ($s['diem_tong'] >= DIEM_DAT) $so_dat++;
    }
}

$title = 'Nhập điểm';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1>Nhập điểm theo lớp</h1>
        <p>Chọn lớp, môn học và học kỳ để nhập điểm cho cả lớp.</p>
    </div>
</div>

<!-- Chọn lớp / môn / học kỳ -->
<form method="get" class="panel plain mb">
    <div class="bar-form">
        <div class="field">
            <label>Lớp</label>
            <select name="ma_lop" required>
                <option value="">-- Chọn lớp --</option>
                <?php foreach ($ds_lop as $l): ?>
                    <option value="<?= e($l['ma_lop']) ?>" <?= $ma_lop == $l['ma_lop'] ? 'selected' : '' ?>><?= e($l['ma_lop']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field grow">
            <label>Môn học</label>
            <select name="ma_mh" required>
                <option value="">-- Chọn môn --</option>
                <?php foreach ($ds_mon as $m): ?>
                    <option value="<?= e($m['ma_mh']) ?>" <?= $ma_mh == $m['ma_mh'] ? 'selected' : '' ?>><?= e($m['ma_mh'] . ' - ' . $m['ten_mh']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label>Học kỳ <small>(vd: 2025-1)</small></label>
            <input name="hoc_ky" list="ds_hoc_ky" required maxlength="10" pattern="\d{4}-[1-3]" title="Dạng năm-kỳ, ví dụ 2025-1" value="<?= e($hoc_ky) ?>">
            <datalist id="ds_hoc_ky">
                <?php foreach ($ds_hoc_ky as $h): ?><option value="<?= e($h['hoc_ky']) ?>"><?php endforeach; ?>
            </datalist>
        </div>
        <div class="field fix"><button class="btn">Mở bảng điểm</button></div>
    </div>
</form>

<?php if (!$ma_lop || !$ma_mh || !$hoc_ky): ?>
    <div class="empty">Chọn đủ lớp, môn học và học kỳ ở trên để bắt đầu nhập điểm.</div>
<?php elseif (!$ds_sv): ?>
    <div class="notice info">Lớp này chưa có sinh viên.</div>
<?php else: ?>
    <p class="mb">
        <span class="chip"><?= count($ds_sv) ?> sinh viên</span>
        <span class="chip"><?= $so_co_diem ?> đã có điểm tổng</span>
        <span class="chip tone-success"><?= $so_dat ?> đạt</span>
        <span class="chip tone-danger"><?= $so_co_diem - $so_dat ?> không đạt</span>
    </p>

    <!-- Bảng nhập điểm: mỗi SV 3 ô, tên ô dạng cc[SV001] để PHP nhận được mảng -->
    <form method="post" class="panel flush plain">
        <div class="scroll">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Sinh viên</th>
                        <th class="c">Chuyên cần 10%</th>
                        <th class="c">Giữa kỳ 30%</th>
                        <th class="c">Cuối kỳ 60%</th>
                        <th class="c">Tổng (hệ 10)</th>
                        <th class="c">Chữ / Hệ 4</th>
                        <th class="c">Kết quả</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($ds_sv as $s): $ma = e($s['ma_sv']); ?>
                    <tr>
                        <td><div class="name"><?= e($s['ho_ten']) ?></div><div class="sub"><?= $ma ?></div></td>
                        <td class="c"><input type="number" class="score" name="cc[<?= $ma ?>]" min="0" max="10" step="0.01" value="<?= $s['diem_chuyen_can'] ?>"></td>
                        <td class="c"><input type="number" class="score" name="gk[<?= $ma ?>]" min="0" max="10" step="0.01" value="<?= $s['diem_giua_ky'] ?>"></td>
                        <td class="c"><input type="number" class="score" name="ck[<?= $ma ?>]" min="0" max="10" step="0.01" value="<?= $s['diem_cuoi_ky'] ?>"></td>
                        <td class="c">
                            <?php if ($s['diem_tong'] !== null): ?>
                                <b class="txt-<?= mau_diem($s['diem_tong']) ?>" style="font-size: 1.15rem"><?= $s['diem_tong'] ?></b>
                            <?php else: ?><span class="mute">—</span><?php endif; ?>
                        </td>
                        <td class="c nowrap">
                            <?php if ($qd = quy_doi_diem($s['diem_tong'])): ?>
                                <span class="chip tone-<?= mau_he4($qd['he4']) ?>"><?= $qd['chu'] ?></span> <?= number_format($qd['he4'], 1) ?>
                            <?php else: ?><span class="mute">—</span><?php endif; ?>
                        </td>
                        <td class="c">
                            <?php if ($s['diem_tong'] === null): ?>
                                <span class="chip">Chưa đủ điểm</span>
                            <?php elseif ($s['diem_tong'] >= DIEM_DAT): ?>
                                <span class="chip tone-success">Đạt</span>
                            <?php else: ?>
                                <span class="chip tone-danger">Không đạt</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; border-top: 1px solid var(--line)">
            <span class="sub">Để trống cả 3 ô = xóa điểm của sinh viên đó. Điểm tổng do CSDL tự tính.</span>
            <button class="btn">Lưu điểm cả lớp</button>
        </div>
    </form>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
