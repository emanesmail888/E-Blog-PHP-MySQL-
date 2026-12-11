<?php
/** Posts in one category. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$category = Database::one('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [query('slug')]);
if (!$category) {
    not_found();
}

$where  = POST_VISIBLE . ' AND p.category_id = ?';
$params = [(int) $category['id']];
$pager  = paginate(posts_count($where, $params), (int) config('blog.posts_per_page'));
$posts  = posts_list($where, $params, 'p.published_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);

view('header', ['pageTitle' => loc($category, 'name'), 'activeNav' => 'cat-' . $category['id']]);
?>
<div class="container page-head" style="--cat: <?= e($category['color']) ?>">
    <p class="eyebrow"><?= e(t('category.eyebrow')) ?></p>
    <h1><?= e(loc($category, 'name')) ?></h1>
    <p class="muted"><?= e(t('home.count', ['n' => $pager['total']])) ?></p>
</div>
<div class="container layout">
    <section>
        <?php view('post-grid', ['posts' => $posts, 'pager' => $pager, 'emptyText' => t('category.empty')]); ?>
    </section>
    <?php view('sidebar'); ?>
</div>
<?php view('footer'); ?>
