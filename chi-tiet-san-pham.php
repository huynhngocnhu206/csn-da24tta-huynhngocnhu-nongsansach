<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// 1. Lấy và kiểm tra id
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$product = null;
if ($id) {
    $stmt = db()->prepare(
        'SELECT sp.*, dm.ten AS ten_danh_muc, dm.bieu_tuong
         FROM san_pham sp
         JOIN danh_muc dm ON dm.id = sp.danh_muc_id
         WHERE sp.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();
}

// 2. Không tìm thấy -> 404
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy sản phẩm';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container section"><h1>Không tìm thấy sản phẩm</h1>'
       . '<p>Sản phẩm này không tồn tại hoặc đã ngừng bán.</p>'
       . '<a class="btn" href="san-pham.php">Quay lại danh sách sản phẩm</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// 3. Sản phẩm liên quan (cùng danh mục)
$rel = db()->prepare(
    'SELECT * FROM san_pham
     WHERE danh_muc_id = :dm AND id <> :id ORDER BY RAND() LIMIT 4'
);
$rel->execute([':dm' => $product['danh_muc_id'], ':id' => $product['id']]);
$related = $rel->fetchAll();

$shop = db()->query('SELECT dien_thoai FROM cua_hang WHERE id = 1')->fetch();
$phone = preg_replace('/\s+/', '', $shop['dien_thoai'] ?? '');

$pageTitle = $product['ten'];
$pageDesc  = mb_substr(strip_tags((string)$product['mo_ta']), 0, 155);
$current   = 'san-pham';

$img       = product_image($product['hinh_anh']);
$inStock   = (float)$product['ton_kho'] > 0;
$discount  = discount_percent($product['gia_cu'], $product['gia']);
$features  = array_filter(array_map('trim', preg_split('/\R/', (string)$product['dac_diem'])));

require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Đường dẫn">
        <a href="san-pham.php">Sản phẩm</a>
        <span aria-hidden="true">/</span>
        <span><?= e($product['ten_danh_muc']) ?></span>
        <span aria-hidden="true">/</span>
        <span aria-current="page"><?= e($product['ten']) ?></span>
    </nav>

    <article class="detail">
        <div class="detail-media">
            <?php if ($img): ?>
                <img src="<?= e($img) ?>" alt="<?= e($product['ten']) ?>">
            <?php else: ?>
                <div class="img-placeholder big" role="img" aria-label="<?= e($product['ten']) ?>"><?= e(($product['emoji'] ?? '') ?: $product['bieu_tuong']) ?></div>
            <?php endif; ?>
            <?php if ($discount): ?><span class="badge">-<?= $discount ?>%</span><?php endif; ?>
        </div>

        <div class="detail-info">
            <p class="muted"><?= e($product['ten_danh_muc']) ?></p>
            <h1><?= e($product['ten']) ?></h1>

            <p class="price big-price">
                <?= format_price($product['gia']) ?>
                <span class="unit">/ <?= e($product['don_vi']) ?></span>
                <?php if ($discount): ?>
                    <del class="old-price"><?= format_price($product['gia_cu']) ?></del>
                <?php endif; ?>
            </p>

            <p class="stock <?= $inStock ? 'in' : 'out' ?>">
                <?= $inStock ? 'Còn hàng (' . e(format_qty($product['ton_kho'])) . ')' : 'Tạm hết hàng' ?>
            </p>

            <?php if ($inStock):
                $unitStep = qty_step($product['don_vi']);
                $maxQty   = max_qty((float)$product['ton_kho'], $product['don_vi']); ?>
                <form class="buy-form" action="gio-hang.php" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <label for="qty">Số lượng</label>
                    <input id="qty" type="number" name="qty" value="1"
                           min="<?= e($unitStep) ?>" max="<?= e((string)$maxQty) ?>" step="<?= e($unitStep) ?>" required>
                    <button type="submit" class="btn">Thêm vào giỏ hàng</button>
                </form>
                <p class="muted">Cần tư vấn? Gọi <a href="tel:<?= e($phone) ?>"><?= e($shop['dien_thoai'] ?? '') ?></a></p>
            <?php else: ?>
                <button class="btn" disabled>Hết hàng</button>
            <?php endif; ?>

            <h2 class="h-small">Mô tả</h2>
            <p><?= nl2br(e($product['mo_ta'])) ?></p>

            <?php if ($features): ?>
                <h2 class="h-small">Đặc điểm</h2>
                <ul class="feature-list">
                    <?php foreach ($features as $f): ?><li><?= e($f) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </article>

    <section class="origin" aria-labelledby="origin-title">
        <h2 id="origin-title">Nguồn gốc và bảo quản</h2>
        <dl class="spec">
            <?php
            $rows = [
                'Vùng trồng'      => $product['nguon_goc'],
                'Ngày thu hoạch'  => format_date($product['ngay_thu_hoach']),
                'Hạn sử dụng'     => $product['han_su_dung'],
                'Cách bảo quản'   => $product['bao_quan'],
            ];
            foreach ($rows as $label => $value):
                if (!$value) continue; ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </section>

    <?php if ($related): ?>
        <section class="section" aria-labelledby="related-title">
            <h2 id="related-title">Sản phẩm cùng nhóm</h2>
            <div class="product-grid">
                <?php foreach ($related as $r): $rimg = product_image($r['hinh_anh']); ?>
                    <a class="product-card" href="chi-tiet-san-pham.php?id=<?= (int)$r['id'] ?>">
                        <?php if ($rimg): ?>
                            <img src="<?= e($rimg) ?>" alt="<?= e($r['ten']) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="img-placeholder" aria-hidden="true"><?= e(($r['emoji'] ?? '') ?: $product['bieu_tuong']) ?></div>
                        <?php endif; ?>
                        <div class="product-card-body">
                            <h3><?= e($r['ten']) ?></h3>
                            <p class="price"><?= format_price($r['gia']) ?> <span class="unit">/ <?= e($r['don_vi']) ?></span></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
