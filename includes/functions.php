<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape dữ liệu trước khi in ra HTML (chống XSS) */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_price($n): string
{
    return number_format((float)$n, 0, ',', '.') . 'đ';
}

/** Số lượng: 85.5 -> "85,5"; 120 -> "120" */
function format_qty($n): string
{
    $s = number_format((float)$n, 1, ',', '.');
    return preg_replace('/,0$/', '', $s);
}

function format_date(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '';
}

/** Trả về đường dẫn ảnh nếu file tồn tại, ngược lại trả null */
function product_image(?string $file): ?string
{
    if (!$file) return null;
    $path = __DIR__ . '/../assets/img/' . basename($file);
    return is_file($path) ? 'assets/img/' . rawurlencode(basename($file)) : null;
}

/** Sản phẩm bán theo cân thì cho phép nhập 0,5 */
function qty_step(string $unit): string
{
    return $unit === 'kg' ? '0.5' : '1';
}

function discount_percent($old, $new): int
{
    return ($old && $old > $new) ? (int)round(($old - $new) / $old * 100) : 0;
}


// ====================== CSRF, thông báo, chuyển trang ======================
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_ok(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}
function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = [$msg, $type];
}
function show_flash(): void
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if ($f) echo '<p class="alert ' . ($f[1] === 'err' ? 'err' : 'ok') . '" role="status">' . e($f[0]) . '</p>';
}
function go(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ====================== Khách hàng đăng nhập ======================
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}
function require_login(): array
{
    if (!current_user()) {
        flash('Vui lòng đăng nhập để tiếp tục.', 'err');
        go('dang-nhap.php?next=' . urlencode(basename($_SERVER['PHP_SELF'])));
    }
    return current_user();
}
function valid_phone(string $p): bool
{
    return (bool)preg_match('/^(0|\+84)\d{9,10}$/', preg_replace('/[\s.\-]/', '', $p));
}

// ====================== Giỏ hàng (lưu trong session) ======================
function qty_unit_step(string $unit): float
{
    return $unit === 'kg' ? 0.5 : 1.0;
}
function normalize_qty(float $q, string $unit): float
{
    $s = qty_unit_step($unit);
    return max($s, round($q / $s) * $s);
}
function max_qty(float $stock, string $unit): float
{
    $s = qty_unit_step($unit);
    return floor($stock / $s + 1e-9) * $s;
}
function cart_count(): int
{
    return count($_SESSION['cart'] ?? []);
}
/** Trả về [danh sách dòng, tạm tính, ghi chú]. Tự bỏ hàng đã hết và giảm số lượng nếu vượt tồn kho. */
function cart_load(PDO $pdo): array
{
    $cart = $_SESSION['cart'] ?? [];
    $items = [];
    $sum = 0.0;
    $notes = [];
    if (!$cart) return [$items, $sum, $notes];

    $ids = array_map('intval', array_keys($cart));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM san_pham WHERE id IN ($in)");
    $st->execute($ids);
    $rows = [];
    foreach ($st->fetchAll() as $r) $rows[(int)$r['id']] = $r;

    foreach ($cart as $id => $qty) {
        $id = (int)$id;
        if (!isset($rows[$id])) { unset($_SESSION['cart'][$id]); continue; }
        $p = $rows[$id];
        $max = max_qty((float)$p['ton_kho'], $p['don_vi']);
        if ($max <= 0) {
            unset($_SESSION['cart'][$id]);
            $notes[] = '"' . $p['ten'] . '" đã hết hàng nên được bỏ khỏi giỏ.';
            continue;
        }
        if ($qty > $max) {
            $qty = $max;
            $_SESSION['cart'][$id] = $max;
            $notes[] = '"' . $p['ten'] . '" chỉ còn ' . format_qty($max) . ' trong kho, đã điều chỉnh số lượng.';
        }
        $line = (float)$p['gia'] * $qty;
        $items[] = ['p' => $p, 'qty' => (float)$qty, 'line' => $line, 'max' => $max];
        $sum += $line;
    }
    return [$items, $sum, $notes];
}
function shipping_fee(float $subtotal): float
{
    return ($subtotal <= 0 || $subtotal >= FREE_SHIP_FROM) ? 0.0 : (float)SHIP_FEE;
}

// ====================== Đơn hàng ======================
const ORDER_STATUS = [
    'cho_xu_ly'  => 'Chờ xử lý',
    'dang_giao'  => 'Đang giao',
    'hoan_thanh' => 'Hoàn thành',
    'da_huy'     => 'Đã hủy',
];
const PAYMENT_METHODS = [
    'cod'          => 'Thanh toán khi nhận hàng (COD)',
    'chuyen_khoan' => 'Chuyển khoản ngân hàng',
];
function order_next_statuses(string $s): array
{
    $map = ['cho_xu_ly' => ['dang_giao', 'da_huy'], 'dang_giao' => ['hoan_thanh', 'da_huy']];
    return $map[$s] ?? [];
}
function status_badge(string $s): string
{
    return '<span class="status s-' . e($s) . '">' . e(ORDER_STATUS[$s] ?? $s) . '</span>';
}
function format_datetime(?string $d): string
{
    return $d ? date('d/m/Y H:i', strtotime($d)) : '';
}

/** Hủy đơn và hoàn lại tồn kho. $userId != null: chỉ hủy được đơn của người đó. */
function cancel_order(PDO $pdo, int $orderId, array $allowedFrom, ?int $userId = null): bool
{
    $pdo->beginTransaction();
    try {
        $sql = 'SELECT trang_thai FROM don_hang WHERE id = ?' . ($userId ? ' AND nguoi_dung_id = ?' : '') . ' FOR UPDATE';
        $st = $pdo->prepare($sql);
        $st->execute($userId ? [$orderId, $userId] : [$orderId]);
        $cur = $st->fetchColumn();
        if ($cur === false || !in_array($cur, $allowedFrom, true)) {
            $pdo->rollBack();
            return false;
        }
        $items = $pdo->prepare('SELECT san_pham_id, so_luong FROM chi_tiet_don_hang WHERE don_hang_id = ?');
        $items->execute([$orderId]);
        $restore = $pdo->prepare('UPDATE san_pham SET ton_kho = ton_kho + ? WHERE id = ?');
        foreach ($items->fetchAll() as $it) {
            if ($it['san_pham_id']) $restore->execute([$it['so_luong'], $it['san_pham_id']]);
        }
        $pdo->prepare("UPDATE don_hang SET trang_thai = 'da_huy' WHERE id = ?")->execute([$orderId]);
        $pdo->commit();
        return true;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $t;
    }
}
