<?php
/** Posts carrying one tag. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$tag = Database::one('SELECT * FROM tags WHERE slug = ?', [query('slug')]);
if (!$tag) {
    not_found();
}

$where  = POST_VISIBLE . ' AND p.id IN (SELECT post_id FROM post_tags WHERE tag_id = ?)';
$params = [(int) $tag['id']];
$pager  = paginate(posts_count($where, $params), (int) config('blog.posts_per_page'));
$posts  = posts_list($where, $params, 'p.published_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);

view('header', ['pageTitle' => '#' . $tag['name']]);
?>
<div class="container page-head">
    <p class="eyebrow"><?= e(t('tag.eyebrow')) ?></p>
    <h1>#<?= e($tag['name']) ?></h1>
    <p class="muted"><?= e(t('home.count', ['n' => $pager['total']])) ?></p>
</div>
<div class="container layout">
    <section>
        <?php view('post-grid', ['posts' => $posts, 'pager' => $pager]); ?>
    </section>
    <?php view('sidebar'); ?>
</div>
<?php view('footer'); ?>
