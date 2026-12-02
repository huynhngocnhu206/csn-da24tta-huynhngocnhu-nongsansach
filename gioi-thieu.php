<?php
$pageTitle = 'Giới thiệu';
$current   = 'gioi-thieu';
require __DIR__ . '/includes/header.php';

try {
    $shop = db()->query('SELECT * FROM cua_hang WHERE id = 1')->fetch();
    $criteria = db()->query('SELECT * FROM tieu_chi ORDER BY thu_tu, id')->fetchAll();
    $categories = db()->query(
        'SELECT dm.*, COUNT(sp.id) AS so_san_pham
         FROM danh_muc dm LEFT JOIN san_pham sp ON sp.danh_muc_id = dm.id
         GROUP BY dm.id ORDER BY dm.id'
    )->fetchAll();
} catch (PDOException $ex) {
    $shop = false;
}

if (!$shop): ?>
    <div class="container section"><p class="notice">Chưa có thông tin cửa hàng. Hãy chạy file database.sql.</p></div>
<?php
    require __DIR__ . '/includes/footer.php';
    exit;
endif;
?>
       <!-- <section class="hero-art" aria-labelledby="hero-title">
    <div class="hero-content">
        <span class="hero-pill">✦ TƯƠI NGON MỖI NGÀY</span>

        <h1 id="hero-title">
            <?= e($shop['khau_hieu']) ?>
        </h1>

        <p class="hero-sub">
            <?= e($shop['ten']) ?> &mdash; rau củ, trái cây, nấm và nông sản chọn lọc từ nhà vườn, giao đến tận bếp nhà bạn.
        </p>

        <div class="hero-actions">
            <a class="btn" href="san-pham.php">Xem sản phẩm</a>
            <a class="btn btn-ghost" href="#lien-he">Liên hệ</a>
        </div>

        <ul class="hero-points">
            <li>Nguồn gốc rõ ràng</li>
            <li>Thu hoạch trong ngày</li>
            <li>Giao nhanh nội thành</li>
        </ul>
    </div>
</section> -->


<section class="hero-photo" aria-labelledby="hero-title">
    <div class="container">
        <span class="hero-pill">✦ TƯƠI NGON MỖI NGÀY</span>

        <h1 id="hero-title">
            <?= e($shop['khau_hieu']) ?>
        </h1>

        <p class="hero-sub">
            <?= e($shop['ten']) ?> &mdash;
            rau củ, trái cây, nấm và nông sản chọn lọc
            từ nhà vườn, giao đến tận bếp nhà bạn.
        </p>

        <div class="hero-actions">
            <a class="btn" href="san-pham.php">
                Xem sản phẩm
            </a>

            <a class="btn btn-ghost" href="#lien-he">
                Liên hệ
            </a>
        </div>

        <ul class="hero-points">
            <li>Nguồn gốc rõ ràng</li>
            <li>Thu hoạch trong ngày</li>
            <li>Giao nhanh nội thành</li>
        </ul>
    </div>
</section>



<section class="container section about">
    <h2>Câu chuyện của cửa hàng</h2>
    <div class="prose">
        <?php foreach (preg_split('/\R{2,}/', trim($shop['gioi_thieu'])) as $para): ?>
            <p><?= nl2br(e($para)) ?></p>
        <?php endforeach; ?>
    </div>
</section>

<section class="criteria-band">
    <div class="container">
        <h2>Chúng tôi chọn nông sản như thế nào</h2>
        <ol class="criteria-list">
            <?php foreach ($criteria as $c): ?>
                <li>
                    <h3><?= e($c['tieu_de']) ?></h3>
                    <p><?= e($c['noi_dung']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="container section">
    <h2>Nhóm sản phẩm</h2>
    <ul class="category-list">
        <?php foreach ($categories as $dm): ?>
            <li><a class="cat-link" href="san-pham.php?dm=<?= (int)$dm['id'] ?>">
                <span class="cat-icon" aria-hidden="true"><?= e($dm['bieu_tuong']) ?></span>
                <strong><?= e($dm['ten']) ?></strong>
                <span class="muted"><?= (int)$dm['so_san_pham'] ?> sản phẩm</span>
            </a></li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="container section contact" id="lien-he">
    <h2>Liên hệ</h2>
    <div class="contact-grid">
        <dl class="contact-info">
            <dt>Địa chỉ</dt><dd><?= e($shop['dia_chi']) ?></dd>
            <dt>Điện thoại</dt><dd><a href="tel:<?= e(preg_replace('/\s+/', '', $shop['dien_thoai'])) ?>"><?= e($shop['dien_thoai']) ?></a></dd>
            <dt>Email</dt><dd><a href="mailto:<?= e($shop['email']) ?>"><?= e($shop['email']) ?></a></dd>
            <dt>Giờ mở cửa</dt><dd><?= e($shop['gio_mo_cua']) ?></dd>
        </dl>
        <?php if (!empty($shop['ban_do_url'])): ?>
            <iframe class="map" src="<?= e($shop['ban_do_url']) ?>" loading="lazy"
                    title="Bản đồ cửa hàng" referrerpolicy="no-referrer-when-downgrade"></iframe>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
