<?php
require_once 'includes/init.php';
require_login();

// Sinh viên không có trang tổng quan -> chuyển sang trang cá nhân
if ($_SESSION['user']['role'] != 'admin') {
    redirect('sv.php');
}

// ----- Số liệu tổng -----
$tong = q_one("SELECT
    (SELECT COUNT(*) FROM sinhvien) AS so_sv,
    (SELECT COUNT(*) FROM lop)      AS so_lop,
    (SELECT COUNT(*) FROM mon_hoc)  AS so_mh,
    (SELECT COUNT(*) FROM email_log WHERE trang_thai = 'that_bai') AS mail_loi");

// ----- Sĩ số và giới tính theo lớp -----
$theo_lop = q_all("SELECT l.ma_lop, l.ten_lop, l.nganh,
        COUNT(s.ma_sv)            AS si_so,
        SUM(s.gioi_tinh = 'Nam')  AS nam,
        SUM(s.gioi_tinh = 'Nữ')   AS nu
    FROM lop l LEFT JOIN sinhvien s ON s.ma_lop = l.ma_lop
    GROUP BY l.ma_lop, l.ten_lop, l.nganh
    ORDER BY l.ma_lop");
$si_so_max = max(1, ...array_column($theo_lop, 'si_so') ?: [1]);

// ----- Điểm trung bình và tỷ lệ đạt theo môn -----
$theo_mon = q_all("SELECT m.ma_mh, m.ten_mh,
        COUNT(d.id)                   AS so_luot,
        ROUND(AVG(d.diem_tong), 2)    AS diem_tb,
        SUM(d.diem_tong >= ?)         AS so_dat
    FROM mon_hoc m
    LEFT JOIN diem d ON d.ma_mh = m.ma_mh AND d.diem_tong IS NOT NULL
    GROUP BY m.ma_mh, m.ten_mh
    ORDER BY m.ma_mh", [DIEM_DAT]);

// ----- GPA tích lũy hệ 4 của từng SV (dùng các hàm trong init.php) -----
$ds_diem = q_all("SELECT s.ma_sv, s.ho_ten, s.ma_lop, d.ma_mh, d.diem_tong, m.so_tin_chi
                  FROM diem d
                  JOIN mon_hoc m  ON m.ma_mh = d.ma_mh
                  JOIN sinhvien s ON s.ma_sv = d.ma_sv
                  WHERE d.diem_tong IS NOT NULL");

$diem_theo_sv = [];
foreach ($ds_diem as $d) {
    $diem_theo_sv[$d['ma_sv']][] = $d;
}

$ds_gpa = [];
foreach ($diem_theo_sv as $ds) {
    $gpa = tinh_gpa(lan_hoc_cao_nhat($ds));
    $ds_gpa[] = [
        'ma_sv'  => $ds[0]['ma_sv'],
        'ho_ten' => $ds[0]['ho_ten'],
        'ma_lop' => $ds[0]['ma_lop'],
        'gpa4'   => $gpa['he4'],
        'gpa10'  => $gpa['he10'],
    ];
}
usort($ds_gpa, fn($a, $b) => $b['gpa4'] <=> $a['gpa4']);

$top_sv   = array_slice($ds_gpa, 0, 5);
$canh_bao = array_reverse(array_filter($ds_gpa, fn($r) => $r['gpa4'] < GPA_CANH_BAO));

$title = 'Tổng quan';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1>Tổng quan</h1>
        <p>Xin chào <b><?= e($_SESSION['user']['username']) ?></b> · hôm nay <?= date('d/m/Y') ?></p>
    </div>
    <div>
        <a href="sinhvien.php?them=1" class="btn">+ Thêm sinh viên</a>
        <a href="diem.php" class="btn line">Nhập điểm</a>
    </div>
</div>

<!-- Một dải 4 ô số liệu -->
<div class="strip mb">
    <a href="sinhvien.php"><div class="n"><?= $tong['so_sv'] ?></div><div class="l">Sinh viên</div></a>
    <a href="lop.php"><div class="n"><?= $tong['so_lop'] ?></div><div class="l">Lớp học</div></a>
    <a href="monhoc.php"><div class="n"><?= $tong['so_mh'] ?></div><div class="l">Môn học</div></a>
    <a href="email.php?trang_thai=that_bai"><div class="n"><?= $tong['mail_loi'] ?></div><div class="l">Mail gửi lỗi</div></a>
</div>

<div class="cols w3 mb">
    <!-- Kết quả theo môn -->
    <div class="panel flush">
        <div class="panel-t">Kết quả theo môn</div>
        <div class="scroll">
            <table class="tbl">
                <thead><tr><th>Môn học</th><th class="c">Lượt học</th><th class="c">Điểm TB</th><th style="width: 32%">Tỷ lệ đạt</th></tr></thead>
                <tbody>
                <?php foreach ($theo_mon as $r):
                    $ty_le = $r['so_luot'] ? round($r['so_dat'] * 100 / $r['so_luot']) : 0;
                    $mau   = $ty_le >= 80 ? 'success' : ($ty_le >= 50 ? 'warning' : 'danger'); ?>
                    <tr>
                        <td><div class="name"><?= e($r['ten_mh']) ?></div><div class="sub"><?= e($r['ma_mh']) ?></div></td>
                        <td class="c"><?= $r['so_luot'] ?></td>
                        <td class="c">
                            <?php if ($r['diem_tb'] !== null): ?>
                                <span class="chip tone-<?= mau_diem($r['diem_tb']) ?>"><?= $r['diem_tb'] ?></span>
                            <?php else: ?><span class="mute">—</span><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r['so_luot']): ?>
                                <div class="meter <?= $mau ?>"><span style="width: <?= $ty_le ?>%"></span></div>
                                <div class="sub"><?= $ty_le ?>% đạt</div>
                            <?php else: ?><span class="sub">Chưa có điểm</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sĩ số theo lớp -->
    <div class="panel">
        <div class="panel-t">Sĩ số theo lớp</div>
        <?php foreach ($theo_lop as $r): ?>
            <a href="sinhvien.php?ma_lop=<?= urlencode($r['ma_lop']) ?>" class="line-item" style="color: inherit; text-decoration: none">
                <div class="grow">
                    <div class="name"><?= e($r['ma_lop']) ?> <span class="sub">· <?= e($r['nganh']) ?></span></div>
                    <div class="meter"><span style="width: <?= round($r['si_so'] * 100 / $si_so_max) ?>%"></span></div>
                    <div class="sub"><?= (int) $r['nam'] ?> nam · <?= (int) $r['nu'] ?> nữ</div>
                </div>
                <b style="font-size: 1.3rem"><?= $r['si_so'] ?></b>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="cols">
    <!-- Top sinh viên -->
    <div class="panel">
        <div class="panel-t">Top 5 GPA tích lũy (hệ 4)</div>
        <?php foreach ($top_sv as $i => $r): ?>
            <div class="line-item">
                <span class="rank <?= $i == 0 ? 'first' : '' ?>"><?= $i + 1 ?></span>
                <a href="sv.php?ma_sv=<?= urlencode($r['ma_sv']) ?>" class="grow" style="color: inherit">
                    <div class="name"><?= e($r['ho_ten']) ?></div>
                    <div class="sub"><?= e($r['ma_sv']) ?> · <?= e($r['ma_lop']) ?></div>
                </a>
                <div class="right">
                    <b class="txt-<?= mau_he4($r['gpa4']) ?>"><?= number_format($r['gpa4'], 2) ?></b>
                    <div class="sub">hệ 10: <?= number_format($r['gpa10'], 2) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$top_sv): ?><div class="empty">Chưa có dữ liệu điểm</div><?php endif; ?>
    </div>

    <!-- Cảnh báo học vụ -->
    <div class="panel">
        <div class="panel-t">Cảnh báo học vụ <span class="sub">GPA hệ 4 &lt; <?= number_format(GPA_CANH_BAO, 1) ?></span></div>
        <?php foreach ($canh_bao as $r): ?>
            <div class="line-item">
                <a href="sv.php?ma_sv=<?= urlencode($r['ma_sv']) ?>" class="grow" style="color: inherit">
                    <div class="name"><?= e($r['ho_ten']) ?></div>
                    <div class="sub"><?= e($r['ma_sv']) ?> · <?= e($r['ma_lop']) ?></div>
                </a>
                <span class="chip tone-danger"><?= number_format($r['gpa4'], 2) ?></span>
            </div>
        <?php endforeach; ?>
        <?php if (!$canh_bao): ?><div class="empty">Không có sinh viên nào bị cảnh báo</div><?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
