<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = db();

// ---------- Xử lý thao tác ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('Phiên làm việc hết hạn, hãy thử lại.', 'err');
        go('gio-hang.php');
    }
    $action = $_POST['action'] ?? '';

    // Thêm sản phẩm
    if ($action === 'add') {
        $id = (int)($_POST['product_id'] ?? 0);
        $st = $pdo->prepare('SELECT id, ten, don_vi, ton_kho FROM san_pham WHERE id = ?');
        $st->execute([$id]);
        $p = $st->fetch();
        if (!$p || (float)$p['ton_kho'] <= 0) {
            flash('Sản phẩm này hiện đã hết hàng.', 'err');
            go('san-pham.php');
        }
        $qty = normalize_qty((float)str_replace(',', '.', (string)($_POST['qty'] ?? '1')), $p['don_vi']);
        $max = max_qty((float)$p['ton_kho'], $p['don_vi']);
        $total = ($_SESSION['cart'][$id] ?? 0) + $qty;
        if ($total > $max) {
            $total = $max;
            flash('Chỉ còn ' . format_qty($max) . ' ' . $p['don_vi'] . ' trong kho, đã điều chỉnh số lượng.', 'err');
        } else {
            flash('Đã thêm "' . $p['ten'] . '" vào giỏ hàng.');
        }
        $_SESSION['cart'][$id] = $total;
        go('gio-hang.php');
    }

    // Xóa hết
    if (isset($_POST['clear'])) {
        $_SESSION['cart'] = [];
        flash('Đã xóa toàn bộ giỏ hàng.');
        go('gio-hang.php');
    }

    // Xóa một sản phẩm
    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int)$_POST['remove']]);
        flash('Đã xóa sản phẩm khỏi giỏ hàng.');
        go('gio-hang.php');
    }

    // Cập nhật số lượng
    if ($action === 'update' && !empty($_SESSION['cart'])) {
        $ids = array_map('intval', array_keys($_SESSION['cart']));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT id, don_vi FROM san_pham WHERE id IN ($in)");
        $st->execute($ids);
        $units = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ((array)($_POST['qty'] ?? []) as $id => $q) {
            $id = (int)$id;
            if (!isset($_SESSION['cart'][$id]) || !isset($units[$id])) continue;
            $q = (float)str_replace(',', '.', (string)$q);
            if ($q <= 0) unset($_SESSION['cart'][$id]);
            else $_SESSION['cart'][$id] = normalize_qty($q, $units[$id]);
        }
        flash('Đã cập nhật giỏ hàng.');
        go('gio-hang.php');
    }
    go('gio-hang.php');
}

[$items, $subtotal, $notes] = cart_load($pdo);
$ship  = shipping_fee($subtotal);
$total = $subtotal + $ship;

$pageTitle = 'Giỏ hàng';
$current = 'gio-hang';
require __DIR__ . '/includes/header.php';
?>
<div class="container section">
    <h1 class="page-title">Giỏ hàng</h1>
    <?php show_flash(); ?>
    <?php foreach ($notes as $n): ?><p class="alert err"><?= e($n) ?></p><?php endforeach; ?>

<?php if (!$items): ?>
    <p class="notice">Giỏ hàng của bạn đang trống.</p>
    <p><a class="btn" href="san-pham.php">Chọn sản phẩm</a></p>
<?php else: ?>
    <form method="post" action="gio-hang.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th><th><span class="sr-only">Xóa</span></th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): $p = $it['p']; $im = product_image($p['hinh_anh']); ?>
                <tr>
                    <td>
                        <div class="cart-product">
                            <?php if ($im): ?><img class="thumb-sm" src="<?= e($im) ?>" alt=""><?php else: ?><span class="thumb-sm ph" aria-hidden="true">🌿</span><?php endif; ?>
                            <a href="chi-tiet-san-pham.php?id=<?= (int)$p['id'] ?>"><?= e($p['ten']) ?></a>
                        </div>
                    </td>
                    <td><?= format_price($p['gia']) ?> / <?= e($p['don_vi']) ?></td>
                    <td>
                        <input class="qty-input" type="number" name="qty[<?= (int)$p['id'] ?>]"
                               value="<?= e((string)$it['qty']) ?>" min="0" max="<?= e((string)$it['max']) ?>"
                               step="<?= e(qty_step($p['don_vi'])) ?>" aria-label="Số lượng <?= e($p['ten']) ?>">
                    </td>
                    <td><strong><?= format_price($it['line']) ?></strong></td>
                    <td><button type="submit" name="remove" value="<?= (int)$p['id'] ?>" class="link-danger" formnovalidate>Xóa</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="cart-actions">
            <button class="btn btn-ghost" type="submit">Cập nhật số lượng</button>
            <button class="btn btn-ghost" type="submit" name="clear" value="1" formnovalidate onclick="return confirm('Xóa toàn bộ giỏ hàng?');">Xóa giỏ hàng</button>
        </div>
    </form>

    <div class="summary">
        <dl>
            <div><dt>Tạm tính</dt><dd><?= format_price($subtotal) ?></dd></div>
            <div><dt>Phí vận chuyển</dt><dd><?= $ship > 0 ? format_price($ship) : 'Miễn phí' ?></dd></div>
            <div class="sum-total"><dt>Tổng cộng</dt><dd><?= format_price($total) ?></dd></div>
        </dl>
        <?php if ($ship > 0): ?>
            <p class="muted">Mua thêm <?= format_price(FREE_SHIP_FROM - $subtotal) ?> để được miễn phí vận chuyển.</p>
        <?php endif; ?>
        <a class="btn" href="dat-hang.php">Tiến hành đặt hàng</a>
        <a class="btn btn-ghost" href="san-pham.php">Mua thêm</a>
    </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
