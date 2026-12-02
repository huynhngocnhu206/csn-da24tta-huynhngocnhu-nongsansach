<?php
/** Quản lý đơn hàng. Được include từ admin.php (có sẵn $pdo, $view). */

if ($view === 'dh-ct'):
    // ===== CHI TIẾT ĐƠN HÀNG =====
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM don_hang WHERE id = ?');
    $st->execute([$id]);
    $o = $st->fetch();

    if (!$o): ?>
        <p class="alert err">Không tìm thấy đơn hàng.</p>
        <p><a href="admin.php?view=dh">Quay lại danh sách đơn hàng</a></p>
    <?php else:
        $it = $pdo->prepare('SELECT * FROM chi_tiet_don_hang WHERE don_hang_id = ?');
        $it->execute([$o['id']]);
        $lines = $it->fetchAll();
        $next = order_next_statuses($o['trang_thai']);
    ?>
        <p><a href="admin.php?view=dh">&larr; Danh sách đơn hàng</a></p>
        <h2>Đơn <?= e($o['ma_don']) ?> <?= status_badge($o['trang_thai']) ?></h2>
        <p class="muted">Đặt lúc <?= e(format_datetime($o['ngay_tao'])) ?></p>

        <div class="order-grid">
            <section>
                <h3 class="h-small">Người nhận</h3>
                <p><strong><?= e($o['ten_nguoi_nhan']) ?></strong><br>
                   <a href="tel:<?= e(preg_replace('/\s+/', '', $o['so_dien_thoai'])) ?>"><?= e($o['so_dien_thoai']) ?></a><br>
                   <?= e($o['dia_chi']) ?></p>
                <?php if ($o['ghi_chu']): ?><p class="muted">Ghi chú: <?= e($o['ghi_chu']) ?></p><?php endif; ?>
                <p>Thanh toán: <?= e(PAYMENT_METHODS[$o['phuong_thuc_tt']] ?? $o['phuong_thuc_tt']) ?></p>
                <?php if ($o['nguoi_dung_id']): ?>
                    <p><a href="admin.php?view=kh-ct&id=<?= (int)$o['nguoi_dung_id'] ?>">Xem hồ sơ khách hàng</a></p>
                <?php endif; ?>
            </section>

            <section>
                <h3 class="h-small">Cập nhật trạng thái</h3>
                <?php if ($next): ?>
                    <form class="inline-form" method="post" action="admin.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_order">
                        <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                        <div class="field grow">
                            <label for="trang_thai">Chuyển sang</label>
                            <select id="trang_thai" name="trang_thai">
                                <?php foreach ($next as $s): ?>
                                    <option value="<?= e($s) ?>"><?= e(ORDER_STATUS[$s]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field actions"><button class="btn" type="submit">Cập nhật</button></div>
                    </form>
                    <p class="muted">Khi hủy đơn, số lượng hàng sẽ được hoàn lại vào kho.</p>
                <?php else: ?>
                    <p class="muted">Đơn hàng đã kết thúc, không thể đổi trạng thái.</p>
                <?php endif; ?>
            </section>
        </div>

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
            <tfoot>
                <tr><td colspan="3">Tạm tính</td><td><?= format_price($o['tam_tinh']) ?></td></tr>
                <tr><td colspan="3">Phí vận chuyển</td><td><?= format_price($o['phi_van_chuyen']) ?></td></tr>
                <tr><td colspan="3"><strong>Tổng cộng</strong></td><td><strong><?= format_price($o['tong_tien']) ?></strong></td></tr>
            </tfoot>
        </table>
        </div>
    <?php endif;

else:
    // ===== DANH SÁCH ĐƠN HÀNG =====
    $tt = $_GET['tt'] ?? '';
    $kw = trim($_GET['q'] ?? '');
    $where = [];
    $params = [];
    if (isset(ORDER_STATUS[$tt])) { $where[] = 'trang_thai = ?'; $params[] = $tt; }
    if ($kw !== '') {
        $like = '%' . addcslashes($kw, '%_\\') . '%';
        $where[] = '(ma_don LIKE ? OR ten_nguoi_nhan LIKE ? OR so_dien_thoai LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    $sql = 'SELECT * FROM don_hang' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC LIMIT 200';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $orders = $st->fetchAll();

    $counts = $pdo->query('SELECT trang_thai, COUNT(*) FROM don_hang GROUP BY trang_thai')->fetchAll(PDO::FETCH_KEY_PAIR);
    $revenue = (float)$pdo->query("SELECT COALESCE(SUM(tong_tien), 0) FROM don_hang WHERE trang_thai = 'hoan_thanh'")->fetchColumn();
?>
    <p>Doanh thu từ đơn hoàn thành: <strong><?= format_price($revenue) ?></strong></p>

    <nav class="chips" aria-label="Lọc theo trạng thái">
        <a href="admin.php?view=dh" <?= $tt === '' ? 'aria-current="page"' : '' ?>>Tất cả (<?= array_sum($counts) ?>)</a>
        <?php foreach (ORDER_STATUS as $code => $label): ?>
            <a href="admin.php?view=dh&tt=<?= e($code) ?>" <?= $tt === $code ? 'aria-current="page"' : '' ?>><?= e($label) ?> (<?= (int)($counts[$code] ?? 0) ?>)</a>
        <?php endforeach; ?>
    </nav>

    <form class="inline-form" method="get" action="admin.php">
        <input type="hidden" name="view" value="dh">
        <input type="hidden" name="tt" value="<?= e($tt) ?>">
        <div class="field grow"><label for="oq">Tìm đơn hàng</label>
            <input id="oq" type="search" name="q" value="<?= e($kw) ?>" placeholder="Mã đơn, tên hoặc số điện thoại người nhận"></div>
        <div class="field actions"><button class="btn btn-ghost" type="submit">Tìm</button></div>
    </form>

    <div class="table-wrap">
    <table class="admin-table">
        <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Người nhận</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php if (!$orders): ?><tr><td colspan="7">Không có đơn hàng.</td></tr><?php endif; ?>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= e($o['ma_don']) ?></td>
                <td><?= e(format_datetime($o['ngay_tao'])) ?></td>
                <td><?= e($o['ten_nguoi_nhan']) ?><br><span class="muted"><?= e($o['so_dien_thoai']) ?></span></td>
                <td><?= format_price($o['tong_tien']) ?></td>
                <td><?= $o['phuong_thuc_tt'] === 'cod' ? 'COD' : 'Chuyển khoản' ?></td>
                <td><?= status_badge($o['trang_thai']) ?></td>
                <td><a href="admin.php?view=dh-ct&id=<?= (int)$o['id'] ?>">Xem / xử lý</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
