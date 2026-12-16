<?php
// Trang hồ sơ + bảng điểm của 1 sinh viên.
//  - Sinh viên đăng nhập: xem của chính mình, được sửa SĐT và địa chỉ.
//  - Admin: xem bất kỳ SV nào qua sv.php?ma_sv=...
require_once 'includes/init.php';
require_login();

$u = $_SESSION['user'];
$la_admin = ($u['role'] == 'admin');
$ma_sv = $la_admin ? ($_GET['ma_sv'] ?? '') : $u['ma_sv'];

// ===== SINH VIÊN CẬP NHẬT LIÊN HỆ =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$la_admin) {
    q("UPDATE sinhvien SET so_dt = ?, dia_chi = ? WHERE ma_sv = ?",
      [null_neu_rong($_POST['so_dt']), null_neu_rong($_POST['dia_chi']), $ma_sv]);
    flash('Đã cập nhật thông tin liên hệ.');
    redirect('sv.php');
}

// ===== LẤY DỮ LIỆU =====
$sv = q_one("SELECT s.*, l.ten_lop, l.nganh FROM sinhvien s JOIN lop l ON l.ma_lop = s.ma_lop WHERE s.ma_sv = ?", [$ma_sv]);
if (!$sv) {
    flash('Không tìm thấy sinh viên.', 'danger');
    redirect($la_admin ? 'sinhvien.php' : 'logout.php');
}

$ds_diem = q_all("SELECT d.*, m.ten_mh, m.so_tin_chi
                  FROM diem d JOIN mon_hoc m ON m.ma_mh = d.ma_mh
                  WHERE d.ma_sv = ?
                  ORDER BY d.hoc_ky, d.ma_mh", [$ma_sv]);

// Gom điểm theo học kỳ: ['2025-1' => [môn, môn...], '2025-2' => [...]]
$theo_hoc_ky = [];
foreach ($ds_diem as $d) {
    $theo_hoc_ky[$d['hoc_ky']][] = $d;
}

// ----- Kết quả TÍCH LŨY: môn học lại chỉ lấy lần có điểm cao nhất -----
$ds_tich_luy  = lan_hoc_cao_nhat($ds_diem);
$gpa_tich_luy = tinh_gpa($ds_tich_luy);              // ['he10' => ..., 'he4' => ...] hoặc null
$gpa4_tich_luy = $gpa_tich_luy['he4'] ?? null;

// Tín chỉ tích lũy = tổng tín chỉ các môn đã đạt
$tc_tich_luy = 0;
foreach ($ds_tich_luy as $d) {
    if ($d['diem_tong'] >= DIEM_DAT) {
        $tc_tich_luy += $d['so_tin_chi'];
    }
}

$title = $la_admin ? 'Hồ sơ sinh viên' : 'Hồ sơ của tôi';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1><?= e($sv['ho_ten']) ?></h1>
        <p><?= e($sv['ma_sv']) ?> · <?= e($sv['ten_lop']) ?> · <?= e($sv['nganh']) ?></p>
    </div>
    <?php if ($la_admin): ?><a href="sinhvien.php" class="btn gray">← Danh sách sinh viên</a><?php endif; ?>
</div>

<!-- 3 ô kết quả tích lũy -->
<div class="sum">
    <div><span class="sub">GPA tích lũy (hệ 4)</span>
        <b class="txt-<?= mau_he4($gpa4_tich_luy) ?>"><?= $gpa_tich_luy ? number_format($gpa_tich_luy['he4'], 2) : '—' ?></b>
        <span class="sub"><?= $gpa_tich_luy ? 'hệ 10: ' . number_format($gpa_tich_luy['he10'], 2) : '' ?></span></div>
    <div><span class="sub">Tín chỉ tích lũy</span><b><?= $tc_tich_luy ?></b><span class="sub">chỉ tính môn đạt</span></div>
    <div><span class="sub">Xếp loại học lực</span><b><?= xep_loai($gpa4_tich_luy) ?></b><span class="sub">theo GPA hệ 4</span></div>
</div>

<div class="cols w3" style="align-items: start">
    <!-- Bảng điểm theo học kỳ -->
    <div>
        <?php if (!$theo_hoc_ky): ?>
            <div class="panel"><div class="empty">Chưa có điểm.</div></div>
        <?php endif; ?>

        <?php foreach ($theo_hoc_ky as $hoc_ky => $ds): $gpa = tinh_gpa($ds); ?>
            <div class="panel flush mb">
                <div class="panel-t">
                    <span>Học kỳ <?= e($hoc_ky) ?></span>
                    <?php if ($gpa): ?>
                        <span class="sub">GPA kỳ <b class="txt-<?= mau_he4($gpa['he4']) ?>"><?= number_format($gpa['he4'], 2) ?></b> / 4
                            · hệ 10: <?= number_format($gpa['he10'], 2) ?> · <?= xep_loai($gpa['he4']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="scroll">
                    <table class="tbl">
                        <thead><tr><th>Môn học</th><th class="c">TC</th><th class="c">CC</th><th class="c">GK</th><th class="c">CK</th>
                            <th class="c">Hệ 10</th><th class="c">Chữ</th><th class="c">Hệ 4</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($ds as $d): $qd = quy_doi_diem($d['diem_tong']); ?>
                            <tr>
                                <td><div class="name"><?= e($d['ten_mh']) ?></div><div class="sub"><?= e($d['ma_mh']) ?></div></td>
                                <td class="c"><?= $d['so_tin_chi'] ?></td>
                                <td class="c"><?= $d['diem_chuyen_can'] ?? '—' ?></td>
                                <td class="c"><?= $d['diem_giua_ky'] ?? '—' ?></td>
                                <td class="c"><?= $d['diem_cuoi_ky'] ?? '—' ?></td>
                                <td class="c"><b><?= $d['diem_tong'] ?? '—' ?></b></td>
                                <td class="c"><?php if ($qd): ?><span class="chip tone-<?= mau_he4($qd['he4']) ?>"><?= $qd['chu'] ?></span><?php else: ?>—<?php endif; ?></td>
                                <td class="c"><?= $qd ? number_format($qd['he4'], 1) : '—' ?></td>
                                <td><?php if ($d['diem_tong'] !== null && $d['diem_tong'] < DIEM_DAT): ?><span class="chip tone-danger">Học lại</span><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Thông tin cá nhân -->
    <div>
        <div class="panel mb">
            <div class="panel-t">Thông tin cá nhân</div>
            <dl class="kv">
                <dt>Ngày sinh</dt><dd><?= $sv['ngay_sinh'] ? date('d/m/Y', strtotime($sv['ngay_sinh'])) : '—' ?></dd>
                <dt>Giới tính</dt><dd><?= e($sv['gioi_tinh']) ?></dd>
                <dt>Lớp</dt><dd><?= e($sv['ten_lop']) ?></dd>
                <dt>Email</dt><dd><?= e($sv['email']) ?></dd>
                <?php if ($la_admin): ?>
                    <dt>SĐT</dt><dd><?= e($sv['so_dt'] ?? '—') ?></dd>
                    <dt>Địa chỉ</dt><dd><?= e($sv['dia_chi'] ?? '—') ?></dd>
                <?php endif; ?>
            </dl>
        </div>

        <?php if (!$la_admin): ?>
        <form method="post" class="panel">
            <div class="panel-t">Cập nhật liên hệ</div>
            <div class="field"><label>Số điện thoại</label><input name="so_dt" maxlength="15" value="<?= e($sv['so_dt']) ?>"></div>
            <div class="field"><label>Địa chỉ</label><input name="dia_chi" maxlength="200" value="<?= e($sv['dia_chi']) ?>"></div>
            <button class="btn block">Lưu thay đổi</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
