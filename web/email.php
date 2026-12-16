<?php
require_once 'includes/init.php';
require_once 'includes/mailer.php';
require_admin();

// ===== XỬ LÝ CÁC NÚT GỬI =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'gui_bang_diem') {
        // Gửi bảng điểm cho các SV của lớp có điểm trong học kỳ đã chọn
        $ma_lop = $_POST['ma_lop'];
        $hoc_ky = trim($_POST['hoc_ky']);
        $ds = q_all("SELECT DISTINCT s.ma_sv
                     FROM sinhvien s JOIN diem d ON d.ma_sv = s.ma_sv
                     WHERE s.ma_lop = ? AND d.hoc_ky = ?", [$ma_lop, $hoc_ky]);

        $ok = $loi = $bo_qua = 0;
        foreach ($ds as $r) {
            // Chống gửi trùng: bỏ qua SV đã nhận thành công bảng điểm kỳ này
            if (!empty($_POST['bo_qua_da_gui'])) {
                $da_gui = q_one("SELECT id FROM email_log
                                 WHERE ma_sv = ? AND hoc_ky = ? AND trang_thai = 'thanh_cong' LIMIT 1",
                                [$r['ma_sv'], $hoc_ky]);
                if ($da_gui) {
                    $bo_qua++;
                    continue;
                }
            }
            gui_bang_diem($r['ma_sv'], $hoc_ky) ? $ok++ : $loi++;
        }
        flash("Gửi bảng điểm lớp $ma_lop kỳ $hoc_ky: $ok thành công, $loi lỗi, $bo_qua bỏ qua (đã gửi trước đó).",
              $loi ? 'warning' : 'success');
    } elseif ($action == 'gui_thu') {
        gui_mail_thu(trim($_POST['email']))
            ? flash('Đã gửi mail thử thành công.')
            : flash('Gửi mail thử thất bại, xem cột Lỗi trong nhật ký.', 'danger');
    } elseif ($action == 'gui_lai') {
        // Gửi lại 1 mail bị lỗi dựa vào dòng log
        $log = q_one("SELECT * FROM email_log WHERE id = ?", [$_POST['id']]);
        if ($log && $log['ma_sv'] && $log['hoc_ky']) {
            $kq = gui_bang_diem($log['ma_sv'], $log['hoc_ky']);
        } else {
            $kq = $log ? gui_mail_thu($log['email']) : false;
        }
        $kq ? flash('Gửi lại thành công.') : flash('Gửi lại vẫn thất bại.', 'danger');
    }
    redirect('email.php');
}

// ===== LẤY DỮ LIỆU =====
$ds_lop    = q_all("SELECT ma_lop FROM lop ORDER BY ma_lop");
$ds_hoc_ky = q_all("SELECT DISTINCT hoc_ky FROM diem ORDER BY hoc_ky DESC");

// Đếm số mail theo trạng thái để hiện trên nút lọc
$dem = q_one("SELECT COUNT(*) AS tat_ca,
                     SUM(trang_thai = 'thanh_cong') AS thanh_cong,
                     SUM(trang_thai = 'that_bai')   AS that_bai
              FROM email_log");

// Nhật ký: lọc theo trạng thái, lấy 100 dòng mới nhất
$loc = $_GET['trang_thai'] ?? '';
if ($loc != '') {
    $ds_log = q_all("SELECT * FROM email_log WHERE trang_thai = ? ORDER BY id DESC LIMIT 100", [$loc]);
} else {
    $ds_log = q_all("SELECT * FROM email_log ORDER BY id DESC LIMIT 100");
}

$title = 'Gửi mail';
include 'includes/header.php';
?>

<div class="head">
    <div>
        <h1>Gửi mail</h1>
        <p>Gửi bảng điểm cho sinh viên và theo dõi nhật ký gửi.</p>
    </div>
</div>

<?php if (SMTP_USER == ''): ?>
    <div class="notice warning">Chưa cấu hình SMTP trong <code>config.php</code>, mọi lần gửi sẽ thất bại (nhưng vẫn ghi nhật ký).</div>
<?php endif; ?>

<div class="cols w3 mb">
    <!-- Gửi bảng điểm -->
    <form method="post" class="panel" onsubmit="return confirm('Gửi bảng điểm cho cả lớp?')">
        <div class="panel-t">Gửi bảng điểm theo lớp</div>
        <input type="hidden" name="action" value="gui_bang_diem">
        <div class="grid2">
            <div class="field">
                <label>Lớp</label>
                <select name="ma_lop" required>
                    <?php foreach ($ds_lop as $l): ?><option><?= e($l['ma_lop']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Học kỳ</label>
                <select name="hoc_ky" required>
                    <?php foreach ($ds_hoc_ky as $h): ?><option><?= e($h['hoc_ky']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <label class="check"><input type="checkbox" name="bo_qua_da_gui" value="1" checked> Bỏ qua sinh viên đã được gửi thành công kỳ này</label>
        <button class="btn">Gửi bảng điểm</button>
    </form>

    <!-- Gửi thử -->
    <form method="post" class="panel">
        <div class="panel-t">Gửi mail thử</div>
        <input type="hidden" name="action" value="gui_thu">
        <div class="field">
            <label>Email nhận <small>(kiểm tra cấu hình SMTP)</small></label>
            <input type="email" name="email" required placeholder="ban@gmail.com">
        </div>
        <button class="btn line">Gửi thử</button>
    </form>
</div>

<!-- Nhật ký gửi mail -->
<div class="panel flush plain">
    <div class="panel-t">
        <span>Nhật ký gửi mail</span>
        <span class="tabs">
            <a href="email.php" class="<?= $loc == '' ? 'on' : '' ?>">Tất cả <?= (int) $dem['tat_ca'] ?></a>
            <a href="email.php?trang_thai=thanh_cong" class="<?= $loc == 'thanh_cong' ? 'on' : '' ?>">Thành công <?= (int) $dem['thanh_cong'] ?></a>
            <a href="email.php?trang_thai=that_bai" class="<?= $loc == 'that_bai' ? 'on' : '' ?>">Thất bại <?= (int) $dem['that_bai'] ?></a>
        </span>
    </div>
    <div class="scroll">
        <table class="tbl">
            <thead><tr><th>Thời gian</th><th>Người nhận</th><th>Tiêu đề</th><th>Trạng thái</th><th>Người gửi</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ds_log as $g): ?>
                <tr>
                    <td class="nowrap small"><?= date('d/m/Y H:i', strtotime($g['created_at'])) ?></td>
                    <td>
                        <?= e($g['email']) ?>
                        <div><?php if ($g['ma_sv']): ?><span class="chip"><?= e($g['ma_sv']) ?></span><?php else: ?><span class="chip tone-info">mail thử</span><?php endif; ?></div>
                    </td>
                    <td class="small"><?= e($g['tieu_de']) ?></td>
                    <td>
                        <?php if ($g['trang_thai'] == 'thanh_cong'): ?>
                            <span class="chip tone-success">Thành công</span>
                        <?php else: ?>
                            <span class="chip tone-danger">Thất bại</span>
                            <div class="sub txt-danger" style="max-width: 260px"><?= e($g['loi']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e($g['gui_boi']) ?></td>
                    <td class="act">
                        <?php // Chỉ gửi lại được mail bảng điểm hoặc mail thử (mail tài khoản không lưu mật khẩu nên không gửi lại được)
                        if ($g['trang_thai'] == 'that_bai' && ($g['hoc_ky'] || !$g['ma_sv'])): ?>
                            <form method="post">
                                <input type="hidden" name="action" value="gui_lai">
                                <input type="hidden" name="id" value="<?= $g['id'] ?>">
                                <button class="btn line sm">Gửi lại</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ds_log): ?>
                <tr><td colspan="6" class="empty">Chưa có mail nào</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
