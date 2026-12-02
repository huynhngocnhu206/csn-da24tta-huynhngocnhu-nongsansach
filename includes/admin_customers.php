<?php
/** Quản lý khách hàng. Được include từ admin.php (có sẵn $pdo, $view). */

if ($view === 'kh-ct'):
    // ===== HỒ SƠ KHÁCH HÀNG =====
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare("SELECT * FROM nguoi_dung WHERE id = ? AND vai_tro = 'khach'");
    $st->execute([$id]);
    $c = $st->fetch();

    if (!$c): ?>
        <p class="alert err">Không tìm thấy khách hàng.</p>
        <p><a href="admin.php?view=kh">Quay lại danh sách khách hàng</a></p>
    <?php else:
        $od = $pdo->prepare('SELECT * FROM don_hang WHERE nguoi_dung_id = ? ORDER BY id DESC');
        $od->execute([$c['id']]);
        $orders = $od->fetchAll();
        $locked = $c['trang_thai'] === 'khoa';
    ?>
        <p><a href="admin.php?view=kh">&larr; Danh sách khách hàng</a></p>
        <h2><?= e($c['ho_ten']) ?> <?= $locked ? '<span class="status s-da_huy">Đã khóa</span>' : '<span class="status s-hoan_thanh">Hoạt động</span>' ?></h2>

        <dl class="spec">
            <div><dt>Tên đăng nhập</dt><dd><?= e($c['ten_dang_nhap']) ?></dd></div>
            <div><dt>Số điện thoại</dt><dd><?= e($c['so_dien_thoai']) ?></dd></div>
            <div><dt>Địa chỉ</dt><dd><?= e($c['dia_chi'] ?: 'Chưa có') ?></dd></div>
            <div><dt>Ngày đăng ký</dt><dd><?= e(format_datetime($c['ngay_tao'])) ?></dd></div>
        </dl>

        <form method="post" action="admin.php" onsubmit="return confirm('<?= $locked ? 'Mở khóa' : 'Khóa' ?> tài khoản này?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_user">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button class="btn btn-ghost" type="submit"><?= $locked ? 'Mở khóa tài khoản' : 'Khóa tài khoản' ?></button>
        </form>

        <h3 class="h-small">Lịch sử đơn hàng</h3>
        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            <?php if (!$orders): ?><tr><td colspan="5">Khách chưa đặt đơn nào.</td></tr><?php endif; ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['ma_don']) ?></td>
                    <td><?= e(format_datetime($o['ngay_tao'])) ?></td>
                    <td><?= format_price($o['tong_tien']) ?></td>
                    <td><?= status_badge($o['trang_thai']) ?></td>
                    <td><a href="admin.php?view=dh-ct&id=<?= (int)$o['id'] ?>">Xem</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif;

else:
    // ===== DANH SÁCH KHÁCH HÀNG =====
    $kw = trim($_GET['q'] ?? '');
    $sql = "SELECT nd.*, COUNT(dh.id) AS so_don,
                   COALESCE(SUM(CASE WHEN dh.trang_thai = 'hoan_thanh' THEN dh.tong_tien END), 0) AS da_mua
            FROM nguoi_dung nd LEFT JOIN don_hang dh ON dh.nguoi_dung_id = nd.id
            WHERE nd.vai_tro = 'khach'";
    $params = [];
    if ($kw !== '') {
        $like = '%' . addcslashes($kw, '%_\\') . '%';
        $sql .= ' AND (nd.ho_ten LIKE ? OR nd.ten_dang_nhap LIKE ? OR nd.so_dien_thoai LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $sql .= ' GROUP BY nd.id ORDER BY nd.id DESC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $customers = $st->fetchAll();
?>
    <form class="inline-form" method="get" action="admin.php">
        <input type="hidden" name="view" value="kh">
        <div class="field grow"><label for="kq">Tìm khách hàng</label>
            <input id="kq" type="search" name="q" value="<?= e($kw) ?>" placeholder="Họ tên, tên đăng nhập hoặc số điện thoại"></div>
        <div class="field actions"><button class="btn btn-ghost" type="submit">Tìm</button></div>
    </form>

    <div class="table-wrap">
    <table class="admin-table">
        <thead><tr><th>Họ tên</th><th>Tên đăng nhập</th><th>Điện thoại</th><th>Số đơn</th><th>Đã mua (hoàn thành)</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php if (!$customers): ?><tr><td colspan="7">Chưa có khách hàng nào.</td></tr><?php endif; ?>
        <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['ho_ten']) ?></td>
                <td><?= e($c['ten_dang_nhap']) ?></td>
                <td><?= e($c['so_dien_thoai']) ?></td>
                <td><?= (int)$c['so_don'] ?></td>
                <td><?= format_price($c['da_mua']) ?></td>
                <td><?= $c['trang_thai'] === 'khoa' ? '<span class="status s-da_huy">Đã khóa</span>' : 'Hoạt động' ?></td>
                <td><a href="admin.php?view=kh-ct&id=<?= (int)$c['id'] ?>">Xem</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
