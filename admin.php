<?php
/**
 * Trang quản trị: đăng nhập, quản lý sản phẩm, quản lý danh mục.
 * Tài khoản mặc định (tạo tự động lần đầu): admin / admin123  -> hãy đổi sau khi cài.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';   // đã gồm session, CSRF, flash(), go()

$pdo = db();

// ---------- Tiện ích ----------
/** Lưu ảnh tải lên; trả về tên file mới, hoặc $old nếu không có ảnh mới. Ném lỗi nếu ảnh không hợp lệ. */
function save_image(array $file, ?string $old): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $old;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Tải ảnh lên bị lỗi.');
    if ($file['size'] > 2 * 1024 * 1024) throw new RuntimeException('Ảnh tối đa 2MB.');

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');

    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $name)) {
        throw new RuntimeException('Không lưu được ảnh. Kiểm tra quyền ghi thư mục assets/img.');
    }
    delete_image($old);
    return $name;
}
function delete_image(?string $name): void
{
    if (!$name) return;
    $path = __DIR__ . '/assets/img/' . basename($name);
    if (is_file($path)) @unlink($path);
}

// ---------- Tạo tài khoản admin mặc định nếu chưa có ----------
if ((int)$pdo->query('SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro = \'admin\'')->fetchColumn() === 0) {
    $pdo->prepare('INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau, ho_ten, vai_tro) VALUES (?, ?, ?, ?)')
        ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Quản trị viên', 'admin']);
}

// ---------- Đăng xuất ----------
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    go('admin.php');
}

// ---------- Đăng nhập ----------
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if (!csrf_ok()) {
        $loginError = 'Phiên làm việc hết hạn, hãy thử lại.';
    } else {
        $st = $pdo->prepare("SELECT * FROM nguoi_dung WHERE ten_dang_nhap = ? AND vai_tro = 'admin'");
        $st->execute([trim($_POST['username'] ?? '')]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['mat_khau'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => $u['id'], 'name' => $u['ho_ten'] ?: $u['ten_dang_nhap']];
            go('admin.php');
        }
        $loginError = 'Sai tên đăng nhập hoặc mật khẩu.';
    }
}

$pageTitle = 'Quản trị';
$current   = 'quan-tri';

// ---------- Chưa đăng nhập: hiện form ----------
if (empty($_SESSION['admin'])) {
    require __DIR__ . '/includes/header.php'; ?>
    <div class="container section">
        <form class="login-box" method="post" action="admin.php">
            <h1>Đăng nhập quản trị</h1>
            <?php if ($loginError): ?><p class="alert err"><?= e($loginError) ?></p><?php endif; ?>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <div class="field"><label for="username">Tên đăng nhập</label>
                <input id="username" name="username" required autofocus autocomplete="username"></div>
            <div class="field"><label for="password">Mật khẩu</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"></div>
            <button class="btn" type="submit">Đăng nhập</button>
        </form>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// ---------- Xử lý các thao tác POST (đã đăng nhập) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('Phiên làm việc hết hạn, hãy thử lại.', 'err');
        go('admin.php');
    }
    $action = $_POST['action'] ?? '';

    try {
        // --- Lưu sản phẩm (thêm hoặc sửa) ---
        if ($action === 'save_product') {
            $id   = (int)($_POST['id'] ?? 0);
            $ten  = trim($_POST['ten'] ?? '');
            $dmId = (int)($_POST['danh_muc_id'] ?? 0);
            $gia  = (float)($_POST['gia'] ?? 0);
            $giaCu = ($_POST['gia_cu'] ?? '') !== '' ? (float)$_POST['gia_cu'] : null;
            $ton  = (float)($_POST['ton_kho'] ?? 0);
            if ($ten === '' || $dmId <= 0 || $gia < 0 || $ton < 0) {
                throw new RuntimeException('Vui lòng nhập tên, danh mục và giá hợp lệ.');
            }
            $ngay = ($_POST['ngay_thu_hoach'] ?? '') !== '' ? $_POST['ngay_thu_hoach'] : null;

            $old = null;
            if ($id) {
                $st = $pdo->prepare('SELECT hinh_anh FROM san_pham WHERE id = ?');
                $st->execute([$id]);
                $old = $st->fetchColumn() ?: null;
            }
            $img = save_image($_FILES['hinh_anh'] ?? [], $old);

            $data = [
                $dmId, $ten, $gia, $giaCu, trim($_POST['don_vi'] ?? 'kg') ?: 'kg',
                trim($_POST['mo_ta'] ?? ''), trim($_POST['dac_diem'] ?? ''),
                trim($_POST['nguon_goc'] ?? ''), trim($_POST['chung_nhan'] ?? ''),
                $ngay, trim($_POST['han_su_dung'] ?? ''), trim($_POST['bao_quan'] ?? ''),
                $ton, $img,
            ];
            if ($id) {
                $pdo->prepare('UPDATE san_pham SET danh_muc_id=?, ten=?, gia=?, gia_cu=?, don_vi=?, mo_ta=?, dac_diem=?,
                    nguon_goc=?, chung_nhan=?, ngay_thu_hoach=?, han_su_dung=?, bao_quan=?, ton_kho=?, hinh_anh=? WHERE id=?')
                    ->execute([...$data, $id]);
                flash('Đã cập nhật sản phẩm.');
            } else {
                $pdo->prepare('INSERT INTO san_pham (danh_muc_id, ten, gia, gia_cu, don_vi, mo_ta, dac_diem,
                    nguon_goc, chung_nhan, ngay_thu_hoach, han_su_dung, bao_quan, ton_kho, hinh_anh)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($data);
                flash('Đã thêm sản phẩm mới.');
            }
            go('admin.php');
        }

        // --- Xóa sản phẩm ---
        if ($action === 'delete_product') {
            $id = (int)($_POST['id'] ?? 0);

            // Không cho xóa sản phẩm đã có trong đơn hàng của khách
            $chk = $pdo->prepare('SELECT COUNT(DISTINCT don_hang_id) FROM chi_tiet_don_hang WHERE san_pham_id = ?');
            $chk->execute([$id]);
            $soDon = (int)$chk->fetchColumn();
            if ($soDon > 0) {
                throw new RuntimeException('Không thể xóa: sản phẩm này đã có trong ' . $soDon . ' đơn hàng. Hãy đặt tồn kho về 0 để ngừng bán thay vì xóa.');
            }

            $st = $pdo->prepare('SELECT hinh_anh FROM san_pham WHERE id = ?');
            $st->execute([$id]);
            $img = $st->fetchColumn() ?: null;
            $pdo->prepare('DELETE FROM san_pham WHERE id = ?')->execute([$id]);
            delete_image($img);
            flash('Đã xóa sản phẩm.');
            go('admin.php');
        }

        // --- Lưu danh mục ---
        if ($action === 'save_category') {
            $id = (int)($_POST['id'] ?? 0);
            $ten = trim($_POST['ten'] ?? '');
            $bt  = trim($_POST['bieu_tuong'] ?? '') ?: '🌿';
            if ($ten === '') throw new RuntimeException('Tên danh mục không được để trống.');
            if ($id) {
                $pdo->prepare('UPDATE danh_muc SET ten = ?, bieu_tuong = ? WHERE id = ?')->execute([$ten, $bt, $id]);
                flash('Đã cập nhật danh mục.');
            } else {
                $pdo->prepare('INSERT INTO danh_muc (ten, bieu_tuong) VALUES (?, ?)')->execute([$ten, $bt]);
                flash('Đã thêm danh mục.');
            }
            go('admin.php?view=dm');
        }

        // --- Cập nhật trạng thái đơn hàng ---
        if ($action === 'update_order') {
            $id  = (int)($_POST['id'] ?? 0);
            $new = $_POST['trang_thai'] ?? '';
            $st = $pdo->prepare('SELECT trang_thai FROM don_hang WHERE id = ?');
            $st->execute([$id]);
            $cur = $st->fetchColumn();
            if ($cur === false) throw new RuntimeException('Không tìm thấy đơn hàng.');
            if (!in_array($new, order_next_statuses($cur), true)) {
                throw new RuntimeException('Không thể chuyển đơn sang trạng thái này.');
            }
            if ($new === 'da_huy') {
                cancel_order($pdo, $id, ['cho_xu_ly', 'dang_giao']);
            } else {
                $pdo->prepare('UPDATE don_hang SET trang_thai = ? WHERE id = ?')->execute([$new, $id]);
            }
            flash('Đã cập nhật trạng thái đơn hàng.');
            go('admin.php?view=dh-ct&id=' . $id);
        }

        // --- Khóa / mở khóa khách hàng ---
        if ($action === 'toggle_user') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE nguoi_dung SET trang_thai = IF(trang_thai = 'khoa', 'hoat_dong', 'khoa') WHERE id = ? AND vai_tro = 'khach'")->execute([$id]);
            flash('Đã cập nhật trạng thái tài khoản.');
            go('admin.php?view=kh-ct&id=' . $id);
        }

        // --- Đổi mật khẩu quản trị ---
        if ($action === 'change_password') {
            $st = $pdo->prepare("SELECT * FROM nguoi_dung WHERE id = ? AND vai_tro = 'admin'");
            $st->execute([(int)$_SESSION['admin']['id']]);
            $me   = $st->fetch();
            $old  = $_POST['mat_khau_cu'] ?? '';
            $new  = $_POST['mat_khau_moi'] ?? '';
            $new2 = $_POST['nhap_lai'] ?? '';

            if (!$me || !password_verify($old, $me['mat_khau'])) throw new RuntimeException('Mật khẩu hiện tại chưa đúng.');
            if (strlen($new) < 8)   throw new RuntimeException('Mật khẩu mới cần ít nhất 8 ký tự.');
            if ($new !== $new2)     throw new RuntimeException('Hai mật khẩu mới nhập chưa giống nhau.');
            if ($new === $old)      throw new RuntimeException('Mật khẩu mới phải khác mật khẩu hiện tại.');

            $pdo->prepare('UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('Đã đổi mật khẩu thành công.');
            go('admin.php?view=tk');
        }

        // --- Xóa danh mục (chỉ khi rỗng) ---
        if ($action === 'delete_category') {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare('SELECT COUNT(*) FROM san_pham WHERE danh_muc_id = ?');
            $st->execute([$id]);
            if ($st->fetchColumn() > 0) {
                throw new RuntimeException('Danh mục còn sản phẩm. Hãy chuyển hoặc xóa sản phẩm trước.');
            }
            $pdo->prepare('DELETE FROM danh_muc WHERE id = ?')->execute([$id]);
            flash('Đã xóa danh mục.');
            go('admin.php?view=dm');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        go($_SERVER['HTTP_REFERER'] ?? 'admin.php');
    }
}

// ---------- Hiển thị ----------
$view = $_GET['view'] ?? 'sp';
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$categories = $pdo->query('SELECT * FROM danh_muc ORDER BY id')->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="container section">
    <div class="admin-top">
        <h1>Quản trị</h1>
        <p class="muted">Xin chào, <?= e($_SESSION['admin']['name']) ?> &middot; <a href="admin.php?logout=1">Đăng xuất</a></p>
    </div>

    <nav class="tabs" aria-label="Chức năng quản trị">
        <a href="admin.php" <?= in_array($view, ['sp', 'sp-form'], true) ? 'aria-current="page"' : '' ?>>Sản phẩm</a>
        <a href="admin.php?view=dm" <?= $view === 'dm' ? 'aria-current="page"' : '' ?>>Danh mục</a>
        <a href="admin.php?view=dh" <?= in_array($view, ['dh', 'dh-ct'], true) ? 'aria-current="page"' : '' ?>>Đơn hàng</a>
        <a href="admin.php?view=kh" <?= in_array($view, ['kh', 'kh-ct'], true) ? 'aria-current="page"' : '' ?>>Khách hàng</a>
        <a href="admin.php?view=tk" <?= $view === 'tk' ? 'aria-current="page"' : '' ?>>Tài khoản</a>
    </nav>

    <?php if ($flash): ?><p class="alert <?= $flash[1] === 'err' ? 'err' : 'ok' ?>" role="status"><?= e($flash[0]) ?></p><?php endif; ?>

<?php if ($view === 'sp-form'):
    // ===== FORM THÊM / SỬA SẢN PHẨM =====
    $id = (int)($_GET['id'] ?? 0);
    $p = ['danh_muc_id' => $categories[0]['id'] ?? 0, 'ten' => '', 'gia' => '', 'gia_cu' => '', 'don_vi' => 'kg', 'mo_ta' => '',
          'dac_diem' => '', 'nguon_goc' => '', 'chung_nhan' => '', 'ngay_thu_hoach' => '', 'han_su_dung' => '',
          'bao_quan' => '', 'ton_kho' => 0, 'hinh_anh' => ''];
    if ($id) {
        $st = $pdo->prepare('SELECT * FROM san_pham WHERE id = ?');
        $st->execute([$id]);
        $found = $st->fetch();
        if (!$found) { echo '<p class="alert err">Không tìm thấy sản phẩm.</p></div>'; require __DIR__ . '/includes/footer.php'; exit; }
        $p = $found;
    }
    $cur = product_image($p['hinh_anh']);
?>
    <h2><?= $id ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h2>
    <form class="admin-form" method="post" action="admin.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_product">
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="field"><label for="ten">Tên sản phẩm *</label>
            <input id="ten" name="ten" value="<?= e($p['ten']) ?>" required></div>
        <div class="field"><label for="danh_muc_id">Danh mục *</label>
            <select id="danh_muc_id" name="danh_muc_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$p['danh_muc_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['ten']) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="field"><label for="gia">Giá bán (đ) *</label>
            <input id="gia" type="number" name="gia" min="0" step="500" value="<?= e((string)$p['gia']) ?>" required></div>
        <div class="field"><label for="gia_cu">Giá cũ (để trống nếu không giảm giá)</label>
            <input id="gia_cu" type="number" name="gia_cu" min="0" step="500" value="<?= e((string)$p['gia_cu']) ?>"></div>
        <div class="field"><label for="don_vi">Đơn vị tính</label>
            <input id="don_vi" name="don_vi" value="<?= e($p['don_vi']) ?>" placeholder="kg, bó 300g, hộp 500g"></div>
        <div class="field"><label for="ton_kho">Số lượng tồn kho</label>
            <input id="ton_kho" type="number" name="ton_kho" min="0" step="0.5" value="<?= e((string)$p['ton_kho']) ?>"></div>
        <div class="field"><label for="chung_nhan">Loại / chứng nhận</label>
            <input id="chung_nhan" name="chung_nhan" value="<?= e($p['chung_nhan']) ?>" placeholder="VietGAP, Hữu cơ, OCOP..."></div>
        <div class="field"><label for="nguon_goc">Nguồn gốc (vùng trồng)</label>
            <input id="nguon_goc" name="nguon_goc" value="<?= e($p['nguon_goc']) ?>"></div>
        <div class="field"><label for="ngay_thu_hoach">Ngày thu hoạch</label>
            <input id="ngay_thu_hoach" type="date" name="ngay_thu_hoach" value="<?= e($p['ngay_thu_hoach']) ?>"></div>
        <div class="field"><label for="han_su_dung">Hạn sử dụng</label>
            <input id="han_su_dung" name="han_su_dung" value="<?= e($p['han_su_dung']) ?>" placeholder="7 - 10 ngày"></div>
        <div class="field wide"><label for="bao_quan">Cách bảo quản</label>
            <input id="bao_quan" name="bao_quan" value="<?= e($p['bao_quan']) ?>"></div>
        <div class="field wide"><label for="mo_ta">Mô tả</label>
            <textarea id="mo_ta" name="mo_ta" rows="4"><?= e($p['mo_ta']) ?></textarea></div>
        <div class="field wide"><label for="dac_diem">Đặc điểm (mỗi dòng một ý)</label>
            <textarea id="dac_diem" name="dac_diem" rows="4"><?= e($p['dac_diem']) ?></textarea></div>
        <div class="field wide"><label for="hinh_anh">Hình ảnh (JPG, PNG, WEBP, tối đa 2MB)</label>
            <?php if ($cur): ?><img class="thumb" src="<?= e($cur) ?>" alt="Ảnh hiện tại"><?php endif; ?>
            <input id="hinh_anh" type="file" name="hinh_anh" accept="image/jpeg,image/png,image/webp"></div>

        <div class="field wide actions">
            <button class="btn" type="submit">Lưu sản phẩm</button>
            <a class="btn btn-ghost" href="admin.php">Hủy</a>
        </div>
    </form>

<?php elseif ($view === 'dm'):
    // ===== QUẢN LÝ DANH MỤC =====
    $counts = $pdo->query('SELECT danh_muc_id, COUNT(*) c FROM san_pham GROUP BY danh_muc_id')->fetchAll(PDO::FETCH_KEY_PAIR);
    $editId = (int)($_GET['id'] ?? 0);
    $editing = null;
    foreach ($categories as $c) if ((int)$c['id'] === $editId) $editing = $c;
?>
    <h2><?= $editing ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2>
    <form class="inline-form" method="post" action="admin.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_category">
        <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
        <div class="field"><label for="c_ten">Tên danh mục</label>
            <input id="c_ten" name="ten" value="<?= e($editing['ten'] ?? '') ?>" required></div>
        <div class="field"><label for="c_bt">Biểu tượng (emoji)</label>
            <input id="c_bt" name="bieu_tuong" value="<?= e($editing['bieu_tuong'] ?? '') ?>" maxlength="4" size="4"></div>
        <div class="field actions">
            <button class="btn" type="submit">Lưu</button>
            <?php if ($editing): ?><a class="btn btn-ghost" href="admin.php?view=dm">Hủy</a><?php endif; ?>
        </div>
    </form>

    <div class="table-wrap">
    <table class="admin-table">
        <thead><tr><th>Biểu tượng</th><th>Tên</th><th>Số sản phẩm</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td><?= e($c['bieu_tuong']) ?></td>
                <td><?= e($c['ten']) ?></td>
                <td><?= (int)($counts[$c['id']] ?? 0) ?></td>
                <td class="row-actions">
                    <a href="admin.php?view=dm&id=<?= (int)$c['id'] ?>">Sửa</a>
                    <form method="post" action="admin.php" onsubmit="return confirm('Xóa danh mục này?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" class="link-danger">Xóa</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

<?php elseif ($view === 'tk'): ?>
    <h2>Đổi mật khẩu</h2>
    <form class="admin-form" method="post" action="admin.php" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="field"><label for="mat_khau_cu">Mật khẩu hiện tại</label>
            <input id="mat_khau_cu" type="password" name="mat_khau_cu" required autocomplete="current-password"></div>
        <div class="field"><label for="mat_khau_moi">Mật khẩu mới (ít nhất 8 ký tự)</label>
            <input id="mat_khau_moi" type="password" name="mat_khau_moi" required minlength="8" autocomplete="new-password"></div>
        <div class="field"><label for="nhap_lai">Nhập lại mật khẩu mới</label>
            <input id="nhap_lai" type="password" name="nhap_lai" required minlength="8" autocomplete="new-password"></div>
        <button class="btn" type="submit">Đổi mật khẩu</button>
    </form>

<?php elseif (in_array($view, ['dh', 'dh-ct'], true)):
    require __DIR__ . '/includes/admin_orders.php';
elseif (in_array($view, ['kh', 'kh-ct'], true)):
    require __DIR__ . '/includes/admin_customers.php';
else:
    // ===== DANH SÁCH SẢN PHẨM =====
    $kw = trim($_GET['q'] ?? '');
    $sql = 'SELECT sp.*, dm.ten AS ten_danh_muc,
                   (SELECT COUNT(DISTINCT ct.don_hang_id) FROM chi_tiet_don_hang ct WHERE ct.san_pham_id = sp.id) AS so_don
            FROM san_pham sp JOIN danh_muc dm ON dm.id = sp.danh_muc_id';
    $params = [];
    if ($kw !== '') { $sql .= ' WHERE sp.ten LIKE ?'; $params[] = '%' . addcslashes($kw, '%_\\') . '%'; }
    $sql .= ' ORDER BY sp.id DESC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();
?>
    <div class="admin-bar">
        <form class="inline-form" method="get" action="admin.php">
            <div class="field grow"><label for="kw">Tìm sản phẩm</label>
                <input id="kw" type="search" name="q" value="<?= e($kw) ?>" placeholder="Nhập tên sản phẩm"></div>
            <div class="field actions"><button class="btn btn-ghost" type="submit">Tìm</button></div>
        </form>
        <a class="btn" href="admin.php?view=sp-form">Thêm sản phẩm</a>
    </div>

    <div class="table-wrap">
    <table class="admin-table">
        <thead><tr><th>Ảnh</th><th>Tên</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="6">Chưa có sản phẩm nào.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): $im = product_image($r['hinh_anh']); ?>
            <tr>
                <td><?php if ($im): ?><img class="thumb-sm" src="<?= e($im) ?>" alt=""><?php else: ?>&ndash;<?php endif; ?></td>
                <td><a href="chi-tiet-san-pham.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener"><?= e($r['ten']) ?></a>
                    <?php if ((int)$r['so_don'] > 0): ?><br><small class="muted">Đã có trong <?= (int)$r['so_don'] ?> đơn hàng</small><?php endif; ?></td>
                <td><?= e($r['ten_danh_muc']) ?></td>
                <td><?= format_price($r['gia']) ?> / <?= e($r['don_vi']) ?></td>
                <td><?= (float)$r['ton_kho'] > 0 ? e(format_qty($r['ton_kho'])) : '<span class="stock out">Hết</span>' ?></td>
                <td class="row-actions">
                    <a href="admin.php?view=sp-form&id=<?= (int)$r['id'] ?>">Sửa</a>
                    <?php if ((int)$r['so_don'] > 0): ?>
                        <button type="button" class="link-danger" style="opacity:.5;cursor:not-allowed"
                                onclick="alert('Không thể xóa sản phẩm này vì đã có trong <?= (int)$r['so_don'] ?> đơn hàng.\n\nNếu muốn ngừng bán, hãy bấm Sửa và đặt tồn kho về 0.');">Xóa</button>
                    <?php else: ?>
                    <form method="post" action="admin.php" onsubmit="return confirm('Xóa sản phẩm này?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_product">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="link-danger">Xóa</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
