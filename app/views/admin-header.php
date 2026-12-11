<?php
/** Admin layout header. Expects $pageTitle and $active (menu key). */
$active = $active ?? '';
$me     = user();
$pendingComments = (int) Database::value("SELECT COUNT(*) FROM comments WHERE status = 'pending'");
$unreadMessages  = (int) Database::value('SELECT COUNT(*) FROM messages WHERE is_read = 0');
$menu = [
    'dashboard'   => ['index.php',       'grid',    t('admin.dashboard'),   0],
    'posts'       => ['posts.php',       'file',    t('admin.posts'),       0],
    'categories'  => ['categories.php',  'folder',  t('admin.categories'),  0],
    'comments'    => ['comments.php',    'comment', t('admin.comments'),    $pendingComments],
    'users'       => ['users.php',       'users',   t('admin.users'),       0],
    'messages'    => ['messages.php',    'mail',    t('admin.messages'),    $unreadMessages],
    'subscribers' => ['subscribers.php', 'rss',     t('admin.subscribers'), 0],
];
?>
<!doctype html>
<html lang="<?= e(LANG) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($pageTitle ?? '') . ' — ' . t('admin.panel')) ?></title>
    <link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('theme');
                var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
</head>
<body class="admin">
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>

<aside class="admin-side" id="admin-side">
    <a class="brand" href="<?= e(url('admin/')) ?>">
        <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="34" height="34">
        <span><?= e(site_name()) ?></span>
    </a>
    <nav aria-label="<?= e(t('admin.panel')) ?>">
<?php foreach ($menu as $key => [$file, $ico, $label, $count]): ?>
        <a href="<?= e(url('admin/' . $file)) ?>" class="<?= $active === $key ? 'is-active' : '' ?>">
            <?= icon($ico) ?> <span><?= e($label) ?></span>
<?php if ($count): ?><span class="pill"><?= $count ?></span><?php endif; ?>
        </a>
<?php endforeach; ?>
    </nav>
    <div class="admin-side-foot">
        <a href="<?= e(url()) ?>"><?= icon('arrow') ?> <span><?= e(t('admin.view_site')) ?></span></a>
    </div>
</aside>

<div class="admin-main">
    <header class="admin-top">
        <button class="icon-btn admin-toggle" type="button" aria-controls="admin-side" aria-expanded="false"
                aria-label="<?= e(t('nav.menu')) ?>"><?= icon('menu', 22) ?></button>
        <h1><?= e($pageTitle ?? '') ?></h1>
        <div class="header-actions">
            <a class="icon-btn lang-switch" href="<?= e(lang_switch_url()) ?>"><?= icon('globe') ?><span><?= e(t('lang.switch')) ?></span></a>
            <button class="icon-btn theme-toggle" type="button" aria-label="<?= e(t('theme.toggle')) ?>">
                <span class="when-light"><?= icon('moon') ?></span><span class="when-dark"><?= icon('sun') ?></span>
            </button>
            <img class="avatar" src="<?= e(avatar_url($me['avatar'])) ?>" alt="<?= e($me['name']) ?>" width="34" height="34">
            <form action="<?= e(url('logout.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-ghost btn-sm" type="submit"><?= icon('logout', 16) ?> <span class="hide-sm"><?= e(t('nav.logout')) ?></span></button>
            </form>
        </div>
    </header>
    <main id="main" class="admin-content">
<?php view('flashes'); ?>
