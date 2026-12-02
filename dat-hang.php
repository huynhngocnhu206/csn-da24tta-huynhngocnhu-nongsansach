<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = db();

$st = $pdo->prepare('SELECT * FROM nguoi_dung WHERE id = ?');
$st->execute([$user['id']]);
$me = $st->fetch();
if (!$me || $me['trang_thai'] !== 'hoat_dong') {
    unset($_SESSION['user']);
    flash('Tài khoản không còn hoạt động.', 'err');
    go('dang-nhap.php');
}

[$items, $subtotal, $notes] = cart_load($pdo);
if (!$items) {
    flash('Giỏ hàng đang trống.', 'err');
    go('san-pham.php');
}
$ship  = shipping_fee($subtotal);
$total = $subtotal + $ship;

$form = [
    'ten'     => $me['ho_ten'] ?? '',
    'sdt'     => $me['so_dien_thoai'] ?? '',
    'dia_chi' => $me['dia_chi'] ?? '',
    'ghi_chu' => '',
    'tt'      => 'cod',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $k => $_) $form[$k] = trim($_POST[$k] ?? '');

    if (!csrf_ok()) $errors[] = 'Phiên làm việc hết hạn, hãy thử lại.';
    if (mb_strlen($form['ten']) < 2 || mb_strlen($form['ten']) > 100) $errors[] = 'Vui lòng nhập tên người nhận (2 - 100 ký tự).';
    if (!valid_phone($form['sdt'])) $errors[] = 'Số điện thoại chưa đúng (ví dụ 0901234567).';
    if (mb_strlen($form['dia_chi']) < 10 || mb_strlen($form['dia_chi']) > 255) $errors[] = 'Vui lòng nhập địa chỉ giao hàng đầy đủ (số nhà, đường, phường/xã, quận/huyện, tỉnh/thành).';
    if (!isset(PAYMENT_METHODS[$form['tt']])) $errors[] = 'Vui lòng chọn phương thức thanh toán.';
    if (mb_strlen($form['ghi_chu']) > 500) $errors[] = 'Ghi chú tối đa 500 ký tự.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Khóa từng dòng sản phẩm và kiểm tra lại tồn kho
            $lines = [];
            $sum = 0.0;
            foreach ($_SESSION['cart'] as $pid => $qty) {
                $s = $pdo->prepare('SELECT * FROM san_pham WHERE id = ? FOR UPDATE');
                $s->execute([(int)$pid]);
                $p = $s->fetch();
                if (!$p || (float)$p['ton_kho'] < $qty) {
                    throw new RuntimeException('"' . ($p['ten'] ?? 'Một sản phẩm') . '" không đủ hàng. Vui lòng kiểm tra lại giỏ hàng.');
                }
                $line = (float)$p['gia'] * $qty;
                $sum += $line;
                $lines[] = ['p' => $p, 'qty' => $qty, 'line' => $line];
            }
            $fee = shipping_fee($sum);

            $pdo->prepare('INSERT INTO don_hang (nguoi_dung_id, ten_nguoi_nhan, so_dien_thoai, dia_chi, ghi_chu, phuong_thuc_tt, tam_tinh, phi_van_chuyen, tong_tien)
                           VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$me['id'], $form['ten'], $form['sdt'], $form['dia_chi'], $form['ghi_chu'] ?: null, $form['tt'], $sum, $fee, $sum + $fee]);
            $orderId = (int)$pdo->lastInsertId();
            $ma = 'NS' . date('ymd') . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE don_hang SET ma_don = ? WHERE id = ?')->execute([$ma, $orderId]);

            $ins = $pdo->prepare('INSERT INTO chi_tiet_don_hang (don_hang_id, san_pham_id, ten_san_pham, don_gia, don_vi, so_luong, thanh_tien) VALUES (?,?,?,?,?,?,?)');
            $dec = $pdo->prepare('UPDATE san_pham SET ton_kho = ton_kho - ? WHERE id = ?');
            foreach ($lines as $l) {
                $ins->execute([$orderId, $l['p']['id'], $l['p']['ten'], $l['p']['gia'], $l['p']['don_vi'], $l['qty'], $l['line']]);
                $dec->execute([$l['qty'], $l['p']['id']]);
            }

            // Lưu thông tin nhận hàng cho lần sau nếu hồ sơ còn trống
            if (empty($me['dia_chi'])) {
                $pdo->prepare('UPDATE nguoi_dung SET dia_chi = ?, so_dien_thoai = COALESCE(NULLIF(so_dien_thoai, \'\'), ?) WHERE id = ?')
                    ->execute([$form['dia_chi'], $form['sdt'], $me['id']]);
            }
            $pdo->commit();

            $_SESSION['cart'] = [];
            flash('Đặt hàng thành công! Mã đơn của bạn là ' . $ma . '.');
            go('don-hang.php?id=' . $orderId);
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $t;
        }
    }
}

$pageTitle = 'Đặt hàng';
$current = 'gio-hang';
require __DIR__ . '/includes/header.php';
?>
<div class="container section">
    <h1 class="page-title">Đặt hàng</h1>
    <?php foreach ($notes as $n): ?><p class="alert err"><?= e($n) ?></p><?php endforeach; ?>
    <?php foreach ($errors as $er): ?><p class="alert err"><?= e($er) ?></p><?php endforeach; ?>

    <div class="checkout">
        <form class="checkout-form" method="post" action="dat-hang.php" novalidate>
            <?= csrf_field() ?>
            <h2>Thông tin người nhận</h2>
            <div class="field"><label for="ten">Họ tên người nhận</label>
                <input id="ten" name="ten" value="<?= e($form['ten']) ?>" required autocomplete="name"></div>
            <div class="field"><label for="sdt">Số điện thoại</label>
                <input id="sdt" type="tel" name="sdt" value="<?= e($form['sdt']) ?>" required autocomplete="tel"></div>
            <div class="field"><label for="dia_chi">Địa chỉ giao hàng</label>
                <textarea id="dia_chi" name="dia_chi" rows="3" required autocomplete="street-address"><?= e($form['dia_chi']) ?></textarea></div>
            <div class="field"><label for="ghi_chu">Ghi chú (không bắt buộc)</label>
                <textarea id="ghi_chu" name="ghi_chu" rows="2" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao"><?= e($form['ghi_chu']) ?></textarea></div>

            <h2>Phương thức thanh toán</h2>
            <?php foreach (PAYMENT_METHODS as $code => $label): ?>
                <label class="radio-row">
                    <input type="radio" name="tt" value="<?= e($code) ?>" <?= $form['tt'] === $code ? 'checked' : '' ?>>
                    <span><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
            <p class="muted">Nếu chọn chuyển khoản, cửa hàng sẽ liên hệ xác nhận thông tin thanh toán sau khi nhận đơn.</p>

            <button class="btn" type="submit">Xác nhận đặt hàng</button>
        </form>

        <aside class="summary" aria-label="Tóm tắt đơn hàng">
            <h2>Đơn hàng của bạn</h2>
            <ul class="mini-list">
                <?php foreach ($items as $it): ?>
                    <li>
                        <span><?= e($it['p']['ten']) ?> &times; <?= e(format_qty($it['qty'])) ?> <?= e($it['p']['don_vi']) ?></span>
                        <span><?= format_price($it['line']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl>
                <div><dt>Tạm tính</dt><dd><?= format_price($subtotal) ?></dd></div>
                <div><dt>Phí vận chuyển</dt><dd><?= $ship > 0 ? format_price($ship) : 'Miễn phí' ?></dd></div>
                <div class="sum-total"><dt>Tổng cộng</dt><dd><?= format_price($total) ?></dd></div>
            </dl>
            <a href="gio-hang.php">Sửa giỏ hàng</a>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
