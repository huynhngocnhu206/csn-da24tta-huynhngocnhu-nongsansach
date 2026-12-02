<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? SITE_NAME;
$current   = $current ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <meta name="description" content="<?= e($pageDesc ?? 'Rau củ, trái cây, nấm sạch có nguồn gốc rõ ràng, giao trong ngày.') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    /* Thanh đăng nhập/đăng ký (đặt sau style.css để luôn được áp dụng) */
    .auth-bar{background:#efe5d3;color:#1f2d1f;font-size:16px}
    .auth-bar .auth-bar-in{display:flex;flex-direction:row;justify-content:space-between;align-items:center;gap:12px;min-height:46px}
    .auth-bar .auth-bar-msg{margin-right:auto}
    .auth-bar .auth-bar-msg a{color:inherit;text-decoration:underline}
    .auth-bar .auth-link{display:flex;flex-direction:row;align-items:center;gap:8px;margin-left:auto;white-space:nowrap}
    .auth-bar .auth-link a{color:inherit;text-decoration:none}
    .auth-bar .auth-link a:hover{color:#2e7d32;text-decoration:underline}
    @media(max-width:600px){.auth-bar .auth-bar-msg{display:none}}
    </style>
</head>
<body>
<div class="auth-bar">
    <div class="container auth-bar-in">
        <span class="auth-bar-msg">Rau củ tươi giao trong ngày! <a href="san-pham.php"><strong>Xem sản phẩm</strong></a></span>
        <div class="auth-link">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v3h16v-3c0-2.8-3.6-5-8-5z"/></svg>
            <?php if ($hdrUser = current_user()): ?>
                <a href="don-hang.php"><?= e($hdrUser['name']) ?></a>/<a href="dang-nhap.php?logout=1">Đăng xuất</a>
            <?php else: ?>
                <a href="dang-nhap.php">Đăng nhập</a>/<a href="dang-ky.php">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="trang-chu.php"><img src="assets/img/logo.svg" alt="" width="40" height="40"><span><?= e(SITE_NAME) ?></span></a>
        <nav class="main-nav" aria-label="Menu chính">
            <a href="trang-chu.php" <?= $current === 'trang-chu' ? 'aria-current="page"' : '' ?>>Trang chủ</a>
            <a href="gioi-thieu.php" <?= $current === 'gioi-thieu' ? 'aria-current="page"' : '' ?>>Giới thiệu</a>
            <a href="san-pham.php" <?= $current === 'san-pham' ? 'aria-current="page"' : '' ?>>Sản phẩm</a>
            <a href="gio-hang.php" <?= $current === 'gio-hang' ? 'aria-current="page"' : '' ?>>Giỏ hàng<?= cart_count() ? ' (' . cart_count() . ')' : '' ?></a>
            <?php if (current_user()): ?>
                <a href="don-hang.php" <?= $current === 'don-hang' ? 'aria-current="page"' : '' ?>>Đơn hàng</a>
            <?php endif; ?>
            <a href="admin.php" <?= $current === 'quan-tri' ? 'aria-current="page"' : '' ?>>Quản trị</a>
        </nav>
    </div>
</header>
<main>
