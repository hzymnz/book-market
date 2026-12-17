<?php
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1B4D5C">
    <title><?= e($pageTitle) ?> | كتابي</title>
    <link rel="preload" href="assets/fonts/plex-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
    <script src="assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>" defer></script>
</head>
<body class="<?= empty($user) ? 'is-guest' : 'is-member' ?> <?= e($bodyClass ?? '') ?>">
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32" width="34" height="34">
                    <rect x="1" y="1" width="30" height="30" rx="9" fill="#1B4D5C"/>
                    <path d="M8 10.5c2.6-1 5.2-.8 8 1v11c-2.8-1.8-5.4-2-8-1z" fill="#F4EEE2"/>
                    <path d="M24 10.5c-2.6-1-5.2-.8-8 1v11c2.8-1.8 5.4-2 8-1z" fill="#D9B26F"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>كتابي</strong>
                <small>جامعة آل البيت</small>
            </span>
        </a>

        <nav class="nav" aria-label="القائمة الرئيسية">
            <?= nav_link('index.php', 'الرئيسية', 'home') ?>
            <?php if (!empty($user) && $user['role'] === 'Admin'): ?>
                <?= nav_link('admin.php', 'لوحة الإدارة', 'shield') ?>
            <?php elseif (!empty($user)): ?>
                <?= nav_link('books.php', 'الكتب', 'search') ?>
                <?= nav_link('my_books.php', 'كتبي', 'shelf') ?>
                <?= nav_link('contact.php', 'تواصل', 'mail') ?>
                <?= nav_link('requests.php', 'طلبات الشراء', 'inbox') ?>
            <?php else: ?>
                <?= nav_link('books.php', 'الكتب', 'search') ?>
                <?= nav_link('contact.php', 'تواصل', 'mail') ?>
                <a class="nav-link" href="index.php#how"><?= icon('clock', 17) ?><span>كيف تعمل</span></a>
                <a class="nav-link" href="index.php#cats"><?= icon('tag', 17) ?><span>التصنيفات</span></a>
            <?php endif; ?>
        </nav>

        <?php if (!empty($user)): ?>
            <div class="user-chip">
                <?= avatar($user['name']) ?>
                <span class="user-name"><?= e($user['name']) ?></span>
                <form method="post" action="logout.php" class="inline">
                    <?= csrf_field() ?>
                    <button class="icon-btn" type="submit" title="تسجيل الخروج" aria-label="تسجيل الخروج"><?= icon('logout') ?></button>
                </form>
            </div>
        <?php else: ?>
            <div class="guest-actions">
                <a class="btn btn-ghost btn-sm" href="login.php">دخول</a>
                <a class="btn btn-primary btn-sm" href="login.php?tab=register">إنشاء حساب</a>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="<?= e($mainClass ?? 'container') ?>">
<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>">
        <span class="alert-icon"><?= icon($flash['type'] === 'success' ? 'check' : 'alert') ?></span>
        <span class="alert-text"><?= e($flash['message']) ?></span>
        <button class="alert-close" type="button" aria-label="إغلاق"><?= icon('close', 16) ?></button>
    </div>
<?php endif; ?>
