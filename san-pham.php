<?php
$pageTitle = 'Sản phẩm';
$current   = 'san-pham';
require __DIR__ . '/includes/header.php';

// ---- 1. Đọc bộ lọc từ URL ----
$q     = trim($_GET['q'] ?? '');
$dm    = filter_input(INPUT_GET, 'dm', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$gia   = $_GET['gia'] ?? '';
$sort  = $_GET['sort'] ?? 'moi';
$page  = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$ranges = [
    'duoi50'  => ['Dưới 50.000đ', 0, 50000],
    '50-100'  => ['50.000đ - 100.000đ', 50000, 100000],
    'tren100' => ['Trên 100.000đ', 100000, null],
];
$sorts = [
    'moi'      => ['Mới nhất', 'sp.id DESC'],
    'gia-tang' => ['Giá thấp đến cao', 'sp.gia ASC'],
    'gia-giam' => ['Giá cao đến thấp', 'sp.gia DESC'],
    'ten'      => ['Tên A - Z', 'sp.ten ASC'],
];
if (!isset($sorts[$sort])) $sort = 'moi';

// ---- 2. Dựng câu truy vấn (luôn dùng tham số, không nối chuỗi) ----
$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(sp.ten LIKE :q1 OR dm.ten LIKE :q2)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
if ($dm)   { $where[] = 'sp.danh_muc_id = :dm';   $params[':dm'] = $dm; }
if (isset($ranges[$gia])) {
    $where[] = 'sp.gia >= :gmin';
    $params[':gmin'] = $ranges[$gia][1];
    if ($ranges[$gia][2] !== null) {
        $where[] = 'sp.gia < :gmax';
        $params[':gmax'] = $ranges[$gia][2];
    }
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count = db()->prepare("SELECT COUNT(*) FROM san_pham sp JOIN danh_muc dm ON dm.id = sp.danh_muc_id $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare(
    "SELECT sp.*, dm.ten AS ten_danh_muc, dm.bieu_tuong
     FROM san_pham sp JOIN danh_muc dm ON dm.id = sp.danh_muc_id
     $whereSql ORDER BY {$sorts[$sort][1]} LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT id, ten FROM danh_muc ORDER BY id')->fetchAll();

function page_url(int $p): string {
    return 'san-pham.php?' . http_build_query(array_merge($_GET, ['page' => $p]));
}
?>
<div class="container section">
    <h1 class="page-title">Sản phẩm</h1>
    <?php show_flash(); ?>

    <form class="filter-bar" method="get" action="san-pham.php">
        <div class="field grow">
            <label for="q">Tìm kiếm</label>
            <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Tên sản phẩm hoặc danh mục">
        </div>
        <div class="field">
            <label for="dm">Danh mục</label>
            <select id="dm" name="dm">
                <option value="">Tất cả</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $dm === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['ten']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="gia">Giá</label>
            <select id="gia" name="gia">
                <option value="">Tất cả</option>
                <?php foreach ($ranges as $k => $r): ?>
                    <option value="<?= e($k) ?>" <?= $gia === $k ? 'selected' : '' ?>><?= e($r[0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="sort">Sắp xếp</label>
            <select id="sort" name="sort">
                <?php foreach ($sorts as $k => $s): ?>
                    <option value="<?= e($k) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($s[0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field actions">
            <button class="btn" type="submit">Lọc</button>
            <a class="btn btn-ghost" href="san-pham.php">Xóa lọc</a>
        </div>
    </form>

    <p class="muted result-count">Tìm thấy <?= $total ?> sản phẩm</p>

    <?php if (!$products): ?>
        <p class="notice">Không có sản phẩm phù hợp. Hãy thử bỏ bớt bộ lọc hoặc đổi từ khóa.</p>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $p):
                $img = product_image($p['hinh_anh']);
                $off = discount_percent($p['gia_cu'], $p['gia']);
                $in  = (float)$p['ton_kho'] > 0; ?>
                <a class="product-card" href="chi-tiet-san-pham.php?id=<?= (int)$p['id'] ?>">
                    <div class="card-media">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="<?= e($p['ten']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="img-placeholder" aria-hidden="true"><?= e($p['bieu_tuong']) ?></div>
                        <?php endif; ?>
                        <?php if ($off): ?><span class="badge">-<?= $off ?>%</span><?php endif; ?>
                    </div>
                    <div class="product-card-body">
                        <p class="muted"><?= e($p['ten_danh_muc']) ?><?= $p['chung_nhan'] ? ', ' . e($p['chung_nhan']) : '' ?></p>
                        <h2><?= e($p['ten']) ?></h2>
                        <p class="price"><?= format_price($p['gia']) ?> <span class="unit">/ <?= e($p['don_vi']) ?></span></p>
                        <?php if (!$in): ?><p class="stock out">Tạm hết hàng</p><?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Phân trang">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a href="<?= e(page_url($i)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
