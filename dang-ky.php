<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// Trang sẽ quay về sau khi đăng nhập (giữ lại nếu khách đến từ giỏ hàng, đặt hàng...)
$allowedNext = ['gio-hang.php', 'dat-hang.php', 'don-hang.php'];
$next = $_GET['next'] ?? $_POST['next'] ?? '';
if (!in_array($next, $allowedNext, true)) $next = 'san-pham.php';

if (current_user()) go($next);

$loginUrl = 'dang-nhap.php' . ($next !== 'san-pham.php' ? '?next=' . urlencode($next) : '');

$form = ['ho_ten' => '', 'ten_dang_nhap' => '', 'so_dien_thoai' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $k => $_) $form[$k] = trim($_POST[$k] ?? '');
    $pass  = $_POST['mat_khau'] ?? '';
    $pass2 = $_POST['nhap_lai'] ?? '';

    if (!csrf_ok()) $errors[] = 'Phiên làm việc hết hạn, hãy thử lại.';
    if (mb_strlen($form['ho_ten']) < 2 || mb_strlen($form['ho_ten']) > 100) $errors[] = 'Họ tên cần từ 2 đến 100 ký tự.';
    if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $form['ten_dang_nhap'])) $errors[] = 'Tên đăng nhập gồm 4 - 30 ký tự: chữ không dấu, số hoặc dấu gạch dưới.';
    if (strtolower($form['ten_dang_nhap']) === 'admin') $errors[] = 'Tên đăng nhập này không được sử dụng.';
    if (!valid_phone($form['so_dien_thoai'])) $errors[] = 'Số điện thoại chưa đúng (ví dụ 0901234567).';
    if (strlen($pass) < 6) $errors[] = 'Mật khẩu cần ít nhất 6 ký tự.';
    if ($pass !== $pass2) $errors[] = 'Hai mật khẩu nhập chưa giống nhau.';

    if (!$errors) {
        $pdo = db();
        $st = $pdo->prepare('SELECT COUNT(*) FROM nguoi_dung WHERE ten_dang_nhap = ?');
        $st->execute([$form['ten_dang_nhap']]);
        if ($st->fetchColumn() > 0) {
            $errors[] = 'Tên đăng nhập đã có người dùng. Hãy chọn tên khác.';
        } else {
            $pdo->prepare("INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau, ho_ten, so_dien_thoai, vai_tro) VALUES (?, ?, ?, ?, 'khach')")
                ->execute([$form['ten_dang_nhap'], password_hash($pass, PASSWORD_DEFAULT), $form['ho_ten'], $form['so_dien_thoai']]);

            // Đăng ký xong: quay về trang đăng nhập (chưa đăng nhập sẵn)
            $_SESSION['prefill_user'] = $form['ten_dang_nhap'];
            flash('Đăng ký thành công! Hãy đăng nhập bằng tài khoản vừa tạo.');
            go($loginUrl);
        }
    }
}

$pageTitle = 'Đăng ký';
$current = 'dang-ky';
require __DIR__ . '/includes/header.php';
?>
<div class="container section">
    <form class="login-box" method="post" action="dang-ky.php" novalidate>
        <h1>Đăng ký tài khoản</h1>
        <p class="muted">Tạo tài khoản để đặt hàng nhanh hơn và theo dõi đơn hàng.</p>
        <?php foreach ($errors as $er): ?><p class="alert err"><?= e($er) ?></p><?php endforeach; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field"><label for="ho_ten">Họ và tên</label>
            <input id="ho_ten" name="ho_ten" value="<?= e($form['ho_ten']) ?>" required autocomplete="name"></div>
        <div class="field"><label for="ten_dang_nhap">Tên đăng nhập</label>
            <input id="ten_dang_nhap" name="ten_dang_nhap" value="<?= e($form['ten_dang_nhap']) ?>" required autocomplete="username"></div>
        <div class="field"><label for="so_dien_thoai">Số điện thoại</label>
            <input id="so_dien_thoai" type="tel" name="so_dien_thoai" value="<?= e($form['so_dien_thoai']) ?>" required autocomplete="tel"></div>
        <div class="field"><label for="mat_khau">Mật khẩu (ít nhất 6 ký tự)</label>
            <input id="mat_khau" type="password" name="mat_khau" required autocomplete="new-password"></div>
        <div class="field"><label for="nhap_lai">Nhập lại mật khẩu</label>
            <input id="nhap_lai" type="password" name="nhap_lai" required autocomplete="new-password"></div>
        <button class="btn" type="submit">Tạo tài khoản</button>

        <div class="auth-divider"><span>Đã có tài khoản?</span></div>
        <a class="btn btn-ghost btn-block" href="<?= e($loginUrl) ?>">Đăng nhập</a>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
