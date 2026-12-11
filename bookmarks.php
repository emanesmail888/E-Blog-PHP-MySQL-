<?php
/** Posts the signed-in reader saved for later. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require_login();

$where  = POST_VISIBLE . ' AND p.id IN (SELECT post_id FROM bookmarks WHERE user_id = ?)';
$params = [(int) user()['id']];
$pager  = paginate(posts_count($where, $params), (int) config('blog.posts_per_page'));
$posts  = posts_list($where, $params, 'p.published_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);

view('header', ['pageTitle' => t('nav.bookmarks')]);
?>
<div class="container page-head">
    <p class="eyebrow"><?= e(t('nav.account')) ?></p>
    <h1><?= e(t('nav.bookmarks')) ?></h1>
</div>
<div class="container layout">
    <section>
        <?php view('post-grid', ['posts' => $posts, 'pager' => $pager, 'emptyText' => t('bookmarks.empty')]); ?>
    </section>
    <?php view('sidebar'); ?>
</div>
<?php view('footer'); ?>
