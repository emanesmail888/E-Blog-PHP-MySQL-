<?php
/** Search titles, summaries, bodies and tags in both languages. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$q = mb_substr(query('q'), 0, 100);
$posts = [];
$pager = paginate(0, 1);

if (mb_strlen($q) >= 2) {
    // Escape LIKE wildcards so "%" and "_" are searched literally.
    $like = '%' . addcslashes($q, '\\%_') . '%';
    $where = POST_VISIBLE . ' AND (
            p.title_ar LIKE ? OR p.title_en LIKE ?
         OR p.excerpt_ar LIKE ? OR p.excerpt_en LIKE ?
         OR p.body_ar LIKE ? OR p.body_en LIKE ?
         OR p.id IN (SELECT pt.post_id FROM post_tags pt JOIN tags t ON t.id = pt.tag_id WHERE t.name LIKE ?)
    )';
    $params = array_fill(0, 7, $like);
    $pager  = paginate(posts_count($where, $params), (int) config('blog.posts_per_page'));
    $posts  = posts_list($where, $params, 'p.published_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);
}

view('header', ['pageTitle' => t('search.title')]);
?>
<div class="container page-head">
    <p class="eyebrow"><?= e(t('search.title')) ?></p>
<?php if ($q !== ''): ?>
    <h1><?= e(t('search.results_for', ['q' => $q])) ?></h1>
    <p class="muted"><?= e(t('search.count', ['n' => $pager['total']])) ?></p>
<?php else: ?>
    <h1><?= e(t('search.prompt')) ?></h1>
<?php endif; ?>
    <form class="inline-form search-page-form" action="<?= e(url('search.php')) ?>" method="get" role="search">
        <label class="sr-only" for="page-search"><?= e(t('search.label')) ?></label>
        <input id="page-search" type="search" name="q" value="<?= e($q) ?>" minlength="2" maxlength="100"
               placeholder="<?= e(t('search.placeholder')) ?>" required>
        <button class="btn btn-primary" type="submit"><?= e(t('search.button')) ?></button>
    </form>
</div>
<div class="container layout">
    <section>
<?php if ($q !== '' && mb_strlen($q) < 2): ?>
        <div class="empty-state"><p><?= e(t('search.too_short')) ?></p></div>
<?php elseif ($q !== ''): ?>
        <?php view('post-grid', ['posts' => $posts, 'pager' => $pager, 'emptyText' => t('search.empty')]); ?>
<?php endif; ?>
    </section>
    <?php view('sidebar'); ?>
</div>
<?php view('footer'); ?>
