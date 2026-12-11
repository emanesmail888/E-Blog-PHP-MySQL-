<?php
/** Public profile: an author and their published posts. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$author = Database::one(
    'SELECT id, name, bio, avatar, created_at FROM users WHERE id = ? AND is_active = 1',
    [(int) query('id')]
);
if (!$author) {
    not_found();
}

$where  = POST_VISIBLE . ' AND p.user_id = ?';
$params = [(int) $author['id']];
$pager  = paginate(posts_count($where, $params), (int) config('blog.posts_per_page'));
$posts  = posts_list($where, $params, 'p.published_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);

view('header', ['pageTitle' => $author['name']]);
?>
<div class="container page-head author-head">
    <img class="avatar avatar-xl" src="<?= e(avatar_url($author['avatar'])) ?>" alt="" width="96" height="96">
    <div>
        <p class="eyebrow"><?= e(t('author.eyebrow')) ?></p>
        <h1><?= e($author['name']) ?></h1>
<?php if ($author['bio']): ?>
        <p><?= e($author['bio']) ?></p>
<?php endif; ?>
        <p class="muted"><?= e(t('author.since', ['date' => format_date($author['created_at'])])) ?> · <?= e(t('home.count', ['n' => $pager['total']])) ?></p>
    </div>
</div>
<div class="container layout">
    <section>
        <?php view('post-grid', ['posts' => $posts, 'pager' => $pager, 'emptyText' => t('author.empty')]); ?>
    </section>
    <?php view('sidebar'); ?>
</div>
<?php view('footer'); ?>
