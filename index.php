<?php
/** Home page: featured story + latest posts. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

// The hero is the newest featured post (or simply the newest post).
$hero = posts_list(POST_VISIBLE, [], 'p.is_featured DESC, p.published_at DESC, p.id DESC', 1)[0] ?? null;

$where  = POST_VISIBLE . ($hero ? ' AND p.id <> ?' : '');
$params = $hero ? [(int) $hero['id']] : [];

$pager = paginate(posts_count($where, $params), (int) config('blog.posts_per_page'));
$posts = posts_list($where, $params, 'p.published_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);

view('header', ['activeNav' => 'home']);
?>
<?php if ($hero && $pager['page'] === 1): ?>
<section class="hero">
    <div class="container">
        <?php view('post-card', ['post' => $hero, 'variant' => 'hero']); ?>
    </div>
</section>
<?php endif; ?>

<div class="container layout">
    <section aria-labelledby="latest-title">
        <div class="section-head">
            <h2 id="latest-title"><?= e(t('home.latest')) ?></h2>
            <span class="muted"><?= e(t('home.count', ['n' => $pager['total'] + ($hero ? 1 : 0)])) ?></span>
        </div>
        <?php view('post-grid', ['posts' => $posts, 'pager' => $pager]); ?>
    </section>
    <?php view('sidebar'); ?>
</div>
<?php view('footer'); ?>
