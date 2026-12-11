<?php
/**
 * Public page header.
 * Expects (all optional): $pageTitle, $pageDescription, $pageImage, $activeNav
 */
$pageTitle       = $pageTitle ?? '';
$pageDescription = $pageDescription ?? pick(config('app.tagline'));
$fullTitle       = $pageTitle !== '' ? $pageTitle . ' — ' . site_name() : site_name() . ' — ' . pick(config('app.tagline'));
$activeNav       = $activeNav ?? '';
$navCategories   = array_slice(categories(), 0, 5);
$me              = user();
?>
<!doctype html>
<html lang="<?= e(LANG) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:type" content="<?= !empty($pageImage) ? 'article' : 'website' ?>">
<?php if (!empty($pageImage)): ?>
    <meta property="og:image" content="<?= e($pageImage) ?>">
<?php endif; ?>
    <link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="alternate" type="application/rss+xml" title="<?= e(site_name()) ?>" href="<?= e(url('feed.php')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script>
        // Apply the saved colour theme before the page paints (avoids a flash).
        (function () {
            try {
                var saved = localStorage.getItem('theme');
                var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>
</head>
<body>
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>

<header class="site-header">
    <div class="container header-bar">
        <a class="brand" href="<?= e(url()) ?>">
            <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="36" height="36">
            <span><?= e(site_name()) ?></span>
        </a>

        <button class="icon-btn nav-toggle" type="button" aria-controls="main-nav" aria-expanded="false"
                aria-label="<?= e(t('nav.menu')) ?>"><?= icon('menu', 22) ?></button>

        <nav class="main-nav" id="main-nav" aria-label="<?= e(t('nav.main')) ?>">
            <a href="<?= e(url()) ?>" class="<?= $activeNav === 'home' ? 'is-active' : '' ?>"><?= e(t('nav.home')) ?></a>
<?php foreach ($navCategories as $cat): ?>
            <a href="<?= e(url('category.php', ['slug' => $cat['slug']])) ?>"
               class="<?= $activeNav === 'cat-' . $cat['id'] ? 'is-active' : '' ?>"><?= e(loc($cat, 'name')) ?></a>
<?php endforeach; ?>
            <a href="<?= e(url('contact.php')) ?>" class="<?= $activeNav === 'contact' ? 'is-active' : '' ?>"><?= e(t('nav.contact')) ?></a>
        </nav>

        <div class="header-actions">
            <form class="search-form" action="<?= e(url('search.php')) ?>" method="get" role="search">
                <label class="sr-only" for="header-search"><?= e(t('search.label')) ?></label>
                <input id="header-search" type="search" name="q" placeholder="<?= e(t('search.placeholder')) ?>"
                       value="<?= e(query('q')) ?>" maxlength="100">
                <button type="submit" aria-label="<?= e(t('search.label')) ?>"><?= icon('search') ?></button>
            </form>

            <a class="icon-btn lang-switch" href="<?= e(lang_switch_url()) ?>" hreflang="<?= e(other_lang()) ?>"
               title="<?= e(t('lang.switch_title')) ?>"><?= icon('globe') ?><span><?= e(t('lang.switch')) ?></span></a>

            <button class="icon-btn theme-toggle" type="button" aria-label="<?= e(t('theme.toggle')) ?>"
                    title="<?= e(t('theme.toggle')) ?>">
                <span class="when-light"><?= icon('moon') ?></span><span class="when-dark"><?= icon('sun') ?></span>
            </button>

<?php if ($me): ?>
            <details class="user-menu">
                <summary>
                    <img src="<?= e(avatar_url($me['avatar'])) ?>" alt="" width="34" height="34">
                    <span class="user-menu-name"><?= e($me['name']) ?></span>
                </summary>
                <div class="user-menu-panel">
                    <a href="<?= e(url('post-edit.php')) ?>"><?= icon('plus') ?> <?= e(t('nav.write')) ?></a>
                    <a href="<?= e(url('my-posts.php')) ?>"><?= icon('file') ?> <?= e(t('nav.my_posts')) ?></a>
                    <a href="<?= e(url('bookmarks.php')) ?>"><?= icon('bookmark') ?> <?= e(t('nav.bookmarks')) ?></a>
                    <a href="<?= e(url('account.php')) ?>"><?= icon('user') ?> <?= e(t('nav.account')) ?></a>
<?php if (is_admin()): ?>
                    <a href="<?= e(url('admin/')) ?>"><?= icon('grid') ?> <?= e(t('nav.admin')) ?></a>
<?php endif; ?>
                    <form action="<?= e(url('logout.php')) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit"><?= icon('logout') ?> <?= e(t('nav.logout')) ?></button>
                    </form>
                </div>
            </details>
<?php else: ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>"><?= e(t('nav.login')) ?></a>
            <a class="btn btn-primary btn-sm hide-sm" href="<?= e(url('register.php')) ?>"><?= e(t('nav.register')) ?></a>
<?php endif; ?>
        </div>
    </div>
</header>

<main id="main">
<?php view('flashes'); ?>
