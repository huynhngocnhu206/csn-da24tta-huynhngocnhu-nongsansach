<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = db();

// Khách tự hủy đơn khi còn "Chờ xử lý"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $id = (int)($_POST['id'] ?? 0);
    if (!csrf_ok()) {
        flash('Phiên làm việc hết hạn, hãy thử lại.', 'err');
    } elseif (cancel_order($pdo, $id, ['cho_xu_ly'], (int)$user['id'])) {
        flash('Đã hủy đơn hàng.');
    } else {
        flash('Đơn hàng đã được xử lý nên không thể hủy. Vui lòng liên hệ cửa hàng.', 'err');
    }
    go('don-hang.php?id=' . $id);
}

$id = (int)($_GET['id'] ?? 0);
$order = null;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM don_hang WHERE id = ? AND nguoi_dung_id = ?');
    $st->execute([$id, $user['id']]);
    $order = $st->fetch();
}

$pageTitle = $order ? 'Đơn hàng ' . $order['ma_don'] : 'Đơn hàng của tôi';
$current = 'don-hang';
require __DIR__ . '/includes/header.php';
?>
<div class="container section">
<?php show_flash(); ?>

<?php if ($id && !$order): ?>
    <h1>Không tìm thấy đơn hàng</h1>
    <p><a class="btn" href="don-hang.php">Xem danh sách đơn hàng</a></p>

<?php elseif ($order):
    $it = $pdo->prepare('SELECT * FROM chi_tiet_don_hang WHERE don_hang_id = ?');
    $it->execute([$order['id']]);
    $lines = $it->fetchAll();
?>
    <p><a href="don-hang.php">&larr; Tất cả đơn hàng</a></p>
    <h1>Đơn hàng <?= e($order['ma_don']) ?> <?= status_badge($order['trang_thai']) ?></h1>
    <p class="muted">Đặt lúc <?= e(format_datetime($order['ngay_tao'])) ?></p>

    <div class="table-wrap">
    <table class="admin-table">
        <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $l): ?>
            <tr>
                <td><?= e($l['ten_san_pham']) ?></td>
                <td><?= format_price($l['don_gia']) ?> / <?= e($l['don_vi']) ?></td>
                <td><?= e(format_qty($l['so_luong'])) ?></td>
                <td><?= format_price($l['thanh_tien']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <div class="order-grid">
        <section>
            <h2 class="h-small">Thông tin nhận hàng</h2>
            <p><strong><?= e($order['ten_nguoi_nhan']) ?></strong><br>
               <?= e($order['so_dien_thoai']) ?><br>
               <?= e($order['dia_chi']) ?></p>
            <?php if ($order['ghi_chu']): ?><p class="muted">Ghi chú: <?= e($order['ghi_chu']) ?></p><?php endif; ?>
            <p>Thanh toán: <?= e(PAYMENT_METHODS[$order['phuong_thuc_tt']] ?? $order['phuong_thuc_tt']) ?></p>
        </section>
        <div class="summary">
            <dl>
                <div><dt>Tạm tính</dt><dd><?= format_price($order['tam_tinh']) ?></dd></div>
                <div><dt>Phí vận chuyển</dt><dd><?= (float)$order['phi_van_chuyen'] > 0 ? format_price($order['phi_van_chuyen']) : 'Miễn phí' ?></dd></div>
                <div class="sum-total"><dt>Tổng cộng</dt><dd><?= format_price($order['tong_tien']) ?></dd></div>
            </dl>
            <?php if ($order['trang_thai'] === 'cho_xu_ly'): ?>
                <form method="post" action="don-hang.php" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                    <button class="btn btn-ghost" type="submit">Hủy đơn hàng</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

<?php else:
    $st = $pdo->prepare('SELECT * FROM don_hang WHERE nguoi_dung_id = ? ORDER BY id DESC');
    $st->execute([$user['id']]);
    $orders = $st->fetchAll();
?>
    <h1 class="page-title">Đơn hàng của tôi</h1>
    <?php if (!$orders): ?>
        <p class="notice">Bạn chưa có đơn hàng nào.</p>
        <p><a class="btn" href="san-pham.php">Mua sắm ngay</a></p>
    <?php else: ?>
        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['ma_don']) ?></td>
                    <td><?= e(format_datetime($o['ngay_tao'])) ?></td>
                    <td><?= format_price($o['tong_tien']) ?></td>
                    <td><?= status_badge($o['trang_thai']) ?></td>
                    <td><a href="don-hang.php?id=<?= (int)$o['id'] ?>">Xem chi tiết</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
