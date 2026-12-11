<?php
/** Admin dashboard: site totals and the latest activity. */

declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_admin();

$stats = Database::one("
    SELECT (SELECT COUNT(*) FROM posts)                              AS posts,
           (SELECT COUNT(*) FROM posts WHERE status = 'draft')       AS drafts,
           (SELECT COALESCE(SUM(views), 0) FROM posts)               AS views,
           (SELECT COUNT(*) FROM categories)                         AS categories,
           (SELECT COUNT(*) FROM users)                              AS users,
           (SELECT COUNT(*) FROM comments)                           AS comments,
           (SELECT COUNT(*) FROM comments WHERE status = 'pending')  AS pending,
           (SELECT COUNT(*) FROM ratings)                            AS ratings,
           (SELECT COUNT(*) FROM messages WHERE is_read = 0)         AS unread,
           (SELECT COUNT(*) FROM subscribers)                        AS subscribers
");

$byCategory = categories(false);
$maxCount   = max(1, ...array_map(static fn ($c) => (int) $c['post_count'], $byCategory ?: [['post_count' => 1]]));

$topPosts = posts_list('1 = 1', [], 'p.views DESC, p.id DESC', 5);
$latestComments = Database::all(
    'SELECT m.*, u.name AS user_name, p.slug, p.title_ar, p.title_en
       FROM comments m JOIN users u ON u.id = m.user_id JOIN posts p ON p.id = m.post_id
      ORDER BY m.created_at DESC, m.id DESC LIMIT 5'
);

view('admin-header', ['pageTitle' => t('admin.dashboard'), 'active' => 'dashboard']);
?>
<div class="stat-grid">
    <a class="stat" href="<?= e(url('admin/posts.php')) ?>">
        <span class="stat-icon"><?= icon('file', 22) ?></span>
        <span class="stat-value"><?= number_format((int) $stats['posts']) ?></span>
        <span class="stat-label"><?= e(t('admin.posts')) ?></span>
        <small><?= e(t('admin.drafts_n', ['n' => (int) $stats['drafts']])) ?></small>
    </a>
    <div class="stat">
        <span class="stat-icon"><?= icon('eye', 22) ?></span>
        <span class="stat-value"><?= number_format((int) $stats['views']) ?></span>
        <span class="stat-label"><?= e(t('admin.total_views')) ?></span>
        <small><?= e(t('admin.ratings_n', ['n' => (int) $stats['ratings']])) ?></small>
    </div>
    <a class="stat" href="<?= e(url('admin/comments.php')) ?>">
        <span class="stat-icon"><?= icon('comment', 22) ?></span>
        <span class="stat-value"><?= number_format((int) $stats['comments']) ?></span>
        <span class="stat-label"><?= e(t('admin.comments')) ?></span>
        <small><?= e(t('admin.pending_n', ['n' => (int) $stats['pending']])) ?></small>
    </a>
    <a class="stat" href="<?= e(url('admin/users.php')) ?>">
        <span class="stat-icon"><?= icon('users', 22) ?></span>
        <span class="stat-value"><?= number_format((int) $stats['users']) ?></span>
        <span class="stat-label"><?= e(t('admin.users')) ?></span>
        <small><?= e(t('admin.subscribers_n', ['n' => (int) $stats['subscribers']])) ?></small>
    </a>
    <a class="stat" href="<?= e(url('admin/messages.php')) ?>">
        <span class="stat-icon"><?= icon('mail', 22) ?></span>
        <span class="stat-value"><?= number_format((int) $stats['unread']) ?></span>
        <span class="stat-label"><?= e(t('admin.unread_messages')) ?></span>
        <small><?= e(t('admin.categories_n', ['n' => (int) $stats['categories']])) ?></small>
    </a>
</div>

<div class="admin-cols">
    <section class="card">
        <h2><?= e(t('admin.posts_by_category')) ?></h2>
        <ul class="bar-list">
<?php foreach ($byCategory as $cat): ?>
            <li>
                <span class="bar-label"><?= e(loc($cat, 'name')) ?></span>
                <span class="bar-track"><span class="bar-fill" style="width: <?= round((int) $cat['post_count'] / $maxCount * 100) ?>%"></span></span>
                <span class="bar-value"><?= (int) $cat['post_count'] ?></span>
            </li>
<?php endforeach; ?>
        </ul>
    </section>

    <section class="card">
        <h2><?= e(t('admin.top_posts')) ?></h2>
        <ol class="rank-list">
<?php foreach ($topPosts as $i => $p): ?>
            <li>
                <span class="rank-num"><?= $i + 1 ?></span>
                <div>
                    <a href="<?= e(url('post.php', ['slug' => $p['slug']])) ?>"><?= e(loc($p, 'title')) ?></a>
                    <small><?= e(t('post.views', ['n' => number_format((int) $p['views'])])) ?> · <?= e($p['author_name']) ?></small>
                </div>
            </li>
<?php endforeach; ?>
        </ol>
    </section>
</div>

<section class="card">
    <div class="head-with-action">
        <h2><?= e(t('admin.latest_comments')) ?></h2>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/comments.php')) ?>"><?= e(t('admin.view_all')) ?></a>
    </div>
<?php if (!$latestComments): ?>
    <p class="muted"><?= e(t('comments.empty')) ?></p>
<?php endif; ?>
    <ul class="activity">
<?php foreach ($latestComments as $c): ?>
        <li>
            <p><strong><?= e($c['user_name']) ?></strong> <?= e(t('admin.commented_on')) ?>
                <a href="<?= e(url('post.php', ['slug' => $c['slug']])) ?>#comments"><?= e(loc($c, 'title')) ?></a>
                <span class="badge badge-<?= e($c['status']) ?>"><?= e(t('status.' . $c['status'])) ?></span></p>
            <p class="muted"><?= e(excerpt($c['body'], 140)) ?> · <?= e(format_date($c['created_at'], true)) ?></p>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php view('admin-footer'); ?>
