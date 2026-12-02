<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// Đăng xuất
if (isset($_GET['logout'])) {
    unset($_SESSION['user']);
    flash('Bạn đã đăng xuất.');
    go('san-pham.php');
}

// Chỉ cho phép quay lại các trang này sau khi đăng nhập
$allowedNext = ['gio-hang.php', 'dat-hang.php', 'don-hang.php'];
$next = $_GET['next'] ?? $_POST['next'] ?? '';
if (!in_array($next, $allowedNext, true)) $next = 'san-pham.php';

if (current_user()) go($next);

// Link sang trang đăng ký (giữ lại trang cần quay về)
$registerUrl = 'dang-ky.php' . ($next !== 'san-pham.php' ? '?next=' . urlencode($next) : '');

$error = '';
// Vừa đăng ký xong thì điền sẵn tên đăng nhập
$username = $_SESSION['prefill_user'] ?? '';
unset($_SESSION['prefill_user']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    if (!csrf_ok()) {
        $error = 'Phiên làm việc hết hạn, hãy thử lại.';
    } else {
        $st = db()->prepare("SELECT * FROM nguoi_dung WHERE ten_dang_nhap = ? AND vai_tro = 'khach'");
        $st->execute([$username]);
        $u = $st->fetch();
        if (!$u || !password_verify($_POST['password'] ?? '', $u['mat_khau'])) {
            $error = 'Sai tên đăng nhập hoặc mật khẩu.';
        } elseif ($u['trang_thai'] !== 'hoat_dong') {
            $error = 'Tài khoản đang bị khóa. Vui lòng liên hệ cửa hàng.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['ho_ten'] ?: $u['ten_dang_nhap']];
            go($next);
        }
    }
}

$pageTitle = 'Đăng nhập';
$current = 'dang-nhap';
require __DIR__ . '/includes/header.php';
?>
<div class="container section">
    <form class="login-box" method="post" action="dang-nhap.php">
        <h1>Đăng nhập</h1>
        <p class="muted">Đăng nhập để đặt hàng và theo dõi đơn hàng của bạn.</p>
        <?php show_flash(); ?>
        <?php if ($error): ?><p class="alert err"><?= e($error) ?></p><?php endif; ?>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field"><label for="username">Tên đăng nhập</label>
            <input id="username" name="username" value="<?= e($username) ?>" required <?= $username === '' ? 'autofocus' : '' ?> autocomplete="username"></div>
        <div class="field"><label for="password">Mật khẩu</label>
            <input id="password" type="password" name="password" required <?= $username !== '' ? 'autofocus' : '' ?> autocomplete="current-password"></div>
        <button class="btn" type="submit">Đăng nhập</button>

        <div class="auth-divider"><span>Chưa có tài khoản?</span></div>
        <a class="btn btn-ghost btn-block" href="<?= e($registerUrl) ?>">Đăng ký</a>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
