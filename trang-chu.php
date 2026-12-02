<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Trang chủ';
$pageDesc  = 'Nông sản sạch từ nhà vườn, giao tận bếp nhà bạn.';
$current   = 'trang-chu';
require __DIR__ . '/includes/header.php';

try {
    $shop = db()->query('SELECT * FROM cua_hang WHERE id = 1')->fetch();
    $categories = db()->query(
        'SELECT dm.*, COUNT(sp.id) AS so_san_pham
         FROM danh_muc dm LEFT JOIN san_pham sp ON sp.danh_muc_id = dm.id
         GROUP BY dm.id ORDER BY dm.id'
    )->fetchAll();
    $baseSql = 'SELECT sp.*, dm.ten AS ten_danh_muc, dm.bieu_tuong
                FROM san_pham sp JOIN danh_muc dm ON dm.id = sp.danh_muc_id WHERE sp.ton_kho > 0';
    $deals    = db()->query($baseSql . ' AND sp.gia_cu IS NOT NULL AND sp.gia_cu > sp.gia ORDER BY (sp.gia_cu - sp.gia) / sp.gia_cu DESC LIMIT 4')->fetchAll();
    $featured = db()->query($baseSql . ' ORDER BY sp.id DESC LIMIT 8')->fetchAll();
    $criteria = db()->query('SELECT * FROM tieu_chi ORDER BY thu_tu, id LIMIT 4')->fetchAll();
    $nProducts = (int)db()->query('SELECT COUNT(*) FROM san_pham')->fetchColumn();
} catch (PDOException $ex) {
    $shop = false;
}
if (!$shop): ?>
    <div class="container section"><p class="notice">Chưa có dữ liệu cửa hàng. Hãy chạy file database.sql.</p></div>
<?php
    require __DIR__ . '/includes/footer.php';
    exit;
endif;

/** In một thẻ sản phẩm (dùng chung cho mục giảm giá và nổi bật) */
function home_card(array $p): void {
    $img = product_image($p['hinh_anh']);
    $off = discount_percent($p['gia_cu'], $p['gia']); ?>
    <a class="product-card" href="chi-tiet-san-pham.php?id=<?= (int)$p['id'] ?>">
        <div class="card-media">
            <?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($p['ten']) ?>" loading="lazy">
            <?php else: ?><div class="img-placeholder" aria-hidden="true"><?= e($p['bieu_tuong']) ?></div><?php endif; ?>
            <?php if ($off): ?><span class="badge">-<?= $off ?>%</span><?php endif; ?>
        </div>
        <div class="product-card-body">
            <p class="muted"><?= e($p['ten_danh_muc']) ?><?= $p['chung_nhan'] ? ', ' . e($p['chung_nhan']) : '' ?></p>
            <h3><?= e($p['ten']) ?></h3>
            <p class="price"><?= format_price($p['gia']) ?> <span class="unit">/ <?= e($p['don_vi']) ?></span></p>
        </div>
    </a>
<?php }
?>
<style>
:root{--h-green:#2f7d3e;--h-dark:#1f5a2b;--h-cream:#fbf6e6;--h-sand:#f3ecd2;--h-ink:#26301f;--h-amber:#f5a623;--h-leaf:#e4efd6}
.home-hero{position:relative;min-height:600px;display:flex;align-items:center;justify-content:center;padding:56px 16px;overflow:hidden;
  background:linear-gradient(rgba(20,60,25,.22),rgba(20,60,25,.22)),url('banner.png') center/cover no-repeat;color:#fff}
.home-card{width:100%;max-width:880px;text-align:center;padding:36px 28px 28px;border-radius:28px;
  background:rgba(70,150,80,.55);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.25);animation:h-rise .8s ease both}
.home-pill{display:inline-block;background:var(--h-amber);color:#fff;font-weight:800;font-size:13px;letter-spacing:.5px;padding:5px 14px;border-radius:999px;margin-bottom:14px}
.home-card h1{margin:0 0 20px;font-size:clamp(24px,4vw,40px);line-height:1.2;text-transform:uppercase;color:#fff}
.home-search{display:flex;max-width:540px;margin:0 auto 24px;background:#fff;border-radius:999px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.18)}
.home-search input{flex:1;border:0;padding:14px 20px;font-size:15px;outline:none;min-width:0;color:#222;background:transparent}
.home-search button{border:0;background:var(--h-amber);color:#fff;font-weight:700;padding:0 24px;cursor:pointer}
.home-quick{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.home-quick a{color:#fff;text-decoration:none;padding:14px 6px;border-radius:16px;font-weight:600;transition:background .2s,transform .2s}
.home-quick a:hover{background:rgba(255,255,255,.2);transform:translateY(-3px)}
.home-quick span{display:block;font-size:34px;margin-bottom:4px}
.home-float{position:absolute;font-size:44px;opacity:.9;animation:h-float 6s ease-in-out infinite;pointer-events:none}
.home-float:nth-child(1){left:5%;top:16%}.home-float:nth-child(2){right:6%;top:22%;animation-delay:1.2s}
.home-float:nth-child(3){left:8%;bottom:14%;animation-delay:2.4s}.home-float:nth-child(4){right:9%;bottom:12%;animation-delay:3.6s}
.home-marquee{background:var(--h-green);color:#fff;overflow:hidden;white-space:nowrap;padding:12px 0;font-weight:600}
.home-marquee div{display:inline-block;animation:h-slide 28s linear infinite}
.home-marquee span{margin:0 26px}
.home-sec{padding:52px 0}.home-sec.sand{background:var(--h-sand)}
.home-head{display:flex;justify-content:space-between;align-items:baseline;gap:12px;margin-bottom:22px}
.home-head h2{margin:0;font-size:28px;color:var(--h-ink)}
.home-head h2:after{content:"";display:block;width:56px;height:4px;border-radius:4px;background:var(--h-green);margin-top:8px}
.home-head a{color:var(--h-green);font-weight:700}
.home-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:-34px;position:relative;z-index:2}
.home-stats div{background:#fff;border-radius:18px;padding:20px 10px;text-align:center;box-shadow:0 10px 28px rgba(47,125,62,.15)}
.home-stats b{display:block;font-size:34px;color:var(--h-green);line-height:1.1}
.home-stats span{color:#5f6b55;font-size:14px}
.home-cats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;padding:0;list-style:none;margin:0}
.home-cats a{display:block;text-align:center;padding:24px 10px;border-radius:20px;text-decoration:none;color:var(--h-ink);background:#fff;border:2px solid transparent;box-shadow:0 4px 14px rgba(0,0,0,.06);transition:transform .25s,border-color .25s,background .25s}
.home-cats a:hover{transform:translateY(-6px) rotate(-1deg);border-color:var(--h-green);background:var(--h-leaf)}
.home-cats .ic{display:block;font-size:44px;margin-bottom:6px;transition:transform .25s}
.home-cats a:hover .ic{transform:scale(1.2)}
.home-deal{background:linear-gradient(135deg,var(--h-dark),var(--h-green));color:#fff;padding:52px 0}
.home-deal .home-head h2{color:#fff}.home-deal .home-head h2:after{background:var(--h-amber)}.home-deal .home-head a{color:#fff}
.home-deal .product-card{color:var(--h-ink)}
.home-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;counter-reset:st;padding:0;margin:0;list-style:none}
.home-steps li{position:relative;background:#fff;border-radius:20px;padding:30px 18px 22px;text-align:center;box-shadow:0 4px 14px rgba(0,0,0,.06)}
.home-steps li:before{counter-increment:st;content:counter(st);position:absolute;top:-14px;left:50%;transform:translateX(-50%);width:32px;height:32px;border-radius:50%;background:var(--h-amber);color:#fff;font-weight:800;display:grid;place-items:center}
.home-steps .ic{font-size:42px;display:block}.home-steps h3{margin:8px 0 4px;color:var(--h-green)}.home-steps p{margin:0;font-size:14px;color:#5f6b55}
.home-why{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px;padding:0;margin:0;list-style:none}
.home-why li{background:#fff;border-left:5px solid var(--h-green);border-radius:14px;padding:18px 20px;box-shadow:0 4px 14px rgba(0,0,0,.06)}
.home-why h3{margin:0 0 6px;color:var(--h-green);font-size:17px}.home-why p{margin:0;font-size:14px;color:#5f6b55}
.home-faq{max-width:820px;margin:0 auto}
.home-faq details{background:#fff;border-radius:14px;margin-bottom:10px;padding:0 20px;box-shadow:0 3px 10px rgba(0,0,0,.05)}
.home-faq summary{cursor:pointer;font-weight:700;padding:16px 0;list-style:none;display:flex;justify-content:space-between;color:var(--h-ink)}
.home-faq summary:after{content:"+";color:var(--h-green);font-size:22px;line-height:1}.home-faq details[open] summary:after{content:"−"}
.home-faq p{margin:0 0 16px;color:#5f6b55}
.home-cta{margin:0;text-align:center;padding:56px 16px;background:var(--h-green);color:#fff}
.home-cta h2{margin:0 0 8px;color:#fff}.home-cta a.tel{color:#fff;font-weight:700}
.home-cta .btn{margin-top:14px;background:var(--h-amber);border-color:var(--h-amber);color:#fff}
.h-rv{opacity:0;transform:translateY(26px);transition:opacity .7s,transform .7s}.h-rv.on{opacity:1;transform:none}
@keyframes h-rise{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:none}}
@keyframes h-float{0%,100%{transform:translateY(0) rotate(-6deg)}50%{transform:translateY(-16px) rotate(6deg)}}
@keyframes h-slide{to{transform:translateX(-50%)}}
@media(max-width:800px){.home-quick,.home-stats,.home-steps{grid-template-columns:repeat(2,1fr)}.home-hero{min-height:auto}.home-float{display:none}}
@media(prefers-reduced-motion:reduce){.home-float,.home-marquee div,.home-card{animation:none}.h-rv{opacity:1;transform:none}}
</style>

<section class="home-hero" aria-labelledby="home-title">
    <span class="home-float" aria-hidden="true">🥕</span><span class="home-float" aria-hidden="true">🍊</span>
    <span class="home-float" aria-hidden="true">🍄</span><span class="home-float" aria-hidden="true">🥬</span>
    <div class="home-card">
        <span class="home-pill">✦ TƯƠI NGON MỖI NGÀY</span>
        <h1 id="home-title"><?= e($shop['khau_hieu']) ?></h1>
        <form class="home-search" action="san-pham.php" method="get" role="search">
            <input type="search" name="q" placeholder="Tìm rau củ, trái cây, nấm..." aria-label="Tìm kiếm sản phẩm">
            <button type="submit">Tìm</button>
        </form>
        <nav class="home-quick" aria-label="Lối tắt">
            <a href="san-pham.php"><span aria-hidden="true">🥬</span>Chợ hôm nay</a>
            <a href="gio-hang.php"><span aria-hidden="true">🛒</span>Giỏ hàng</a>
            <a href="don-hang.php"><span aria-hidden="true">📦</span>Đơn hàng của tôi</a>
            <a href="gioi-thieu.php"><span aria-hidden="true">🏡</span>Về cửa hàng</a>
        </nav>
    </div>
</section>

<div class="home-stats container h-rv">
    <div><b data-count="20" data-suf="+">20+</b><span>Nhà vườn hợp tác</span></div>
    <div><b data-count="<?= $nProducts ?>"><?= $nProducts ?></b><span>Sản phẩm sạch</span></div>
    <div><b data-count="<?= count($categories) ?>"><?= count($categories) ?></b><span>Nhóm sản phẩm</span></div>
    <div><b data-count="24" data-suf="h">24h</b><span>Từ vườn đến bếp</span></div>
</div>

<div class="home-marquee" style="margin-top:34px" aria-hidden="true"><div>
    <?php $mq = '<span>🌱 Nguồn gốc rõ ràng</span><span>🚚 Giao nhanh nội thành</span><span>✅ VietGAP · Hữu cơ</span><span>🧺 Thu hoạch trong ngày</span><span>🎁 Miễn phí giao từ ' . format_price(FREE_SHIP_FROM) . '</span>'; echo $mq . $mq; ?>
</div></div>

<section class="home-sec container h-rv" aria-labelledby="home-cat">
    <div class="home-head"><h2 id="home-cat">Danh mục sản phẩm</h2></div>
    <ul class="home-cats">
        <?php foreach ($categories as $dm): ?>
            <li><a href="san-pham.php?dm=<?= (int)$dm['id'] ?>">
                <span class="ic" aria-hidden="true"><?= e($dm['bieu_tuong']) ?></span>
                <strong><?= e($dm['ten']) ?></strong><br>
                <span class="muted"><?= (int)$dm['so_san_pham'] ?> sản phẩm</span>
            </a></li>
        <?php endforeach; ?>
    </ul>
</section>

<?php if ($deals): ?>
<section class="home-deal h-rv" aria-labelledby="home-deal">
    <div class="container">
        <div class="home-head"><h2 id="home-deal">Đang giảm giá</h2><a href="san-pham.php?sort=gia-tang">Xem tất cả &rarr;</a></div>
        <div class="product-grid"><?php foreach ($deals as $p) home_card($p); ?></div>
    </div>
</section>
<?php endif; ?>

<section class="home-sec container h-rv" aria-labelledby="home-feat">
    <div class="home-head"><h2 id="home-feat">Sản phẩm nổi bật</h2><a href="san-pham.php">Xem tất cả &rarr;</a></div>
    <div class="product-grid"><?php foreach ($featured as $p) home_card($p); ?></div>
</section>

<section class="home-sec sand h-rv" aria-labelledby="home-steps">
    <div class="container">
        <div class="home-head"><h2 id="home-steps">Từ nông trại đến bàn ăn</h2></div>
        <ol class="home-steps">
            <li><span class="ic" aria-hidden="true">🌱</span><h3>Canh tác sạch</h3><p>Nhà vườn đạt chuẩn, hạn chế thuốc bảo vệ thực vật.</p></li>
            <li><span class="ic" aria-hidden="true">🧺</span><h3>Thu hoạch</h3><p>Hái đúng độ chín, ghi rõ ngày thu hoạch.</p></li>
            <li><span class="ic" aria-hidden="true">🔍</span><h3>Kiểm tra</h3><p>Phân loại, lấy mẫu kiểm tra theo từng lô.</p></li>
            <li><span class="ic" aria-hidden="true">🚚</span><h3>Giao tận nhà</h3><p>Đóng gói gọn, giao nhanh để giữ độ tươi.</p></li>
        </ol>
    </div>
</section>

<?php if ($criteria): ?>
<section class="home-sec container h-rv" aria-labelledby="home-why">
    <div class="home-head"><h2 id="home-why">Vì sao chọn <?= e($shop['ten']) ?></h2></div>
    <ul class="home-why">
        <?php foreach ($criteria as $c): ?>
            <li><h3><?= e($c['tieu_de']) ?></h3><p><?= e($c['noi_dung']) ?></p></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>


<section class="home-cta h-rv">
    <h2>Đặt hàng hôm nay, nhận rau tươi trong ngày</h2>
    <p>Gọi <a class="tel" href="tel:<?= e(preg_replace('/\s+/', '', $shop['dien_thoai'])) ?>"><?= e($shop['dien_thoai']) ?></a> hoặc đặt trực tuyến để được giao nhanh.</p>
    <a class="btn" href="san-pham.php">Bắt đầu mua sắm</a>
</section>

<script>
(function(){
 var els=document.querySelectorAll('.h-rv');
 if(!('IntersectionObserver' in window)){els.forEach(function(e){e.classList.add('on')});}
 else{var io=new IntersectionObserver(function(es){es.forEach(function(x){if(x.isIntersecting){x.target.classList.add('on');io.unobserve(x.target)}})},{threshold:.15});els.forEach(function(e){io.observe(e)});}
 document.querySelectorAll('[data-count]').forEach(function(el){
  var end=parseInt(el.dataset.count,10),suf=el.dataset.suf||'',t0=null;
  function step(t){if(!t0)t0=t;var p=Math.min((t-t0)/1200,1);el.textContent=Math.round(end*p)+suf;if(p<1)requestAnimationFrame(step)}
  new IntersectionObserver(function(es,o){if(es[0].isIntersecting){requestAnimationFrame(step);o.disconnect()}}).observe(el);
 });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
