<?php
/** The signed-in author's own posts, with edit and delete. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require_login();

$me = user();

if (is_post()) {
    csrf_check();
    $post = post_by_id((int) input('post_id'));
    if ($post && (int) $post['user_id'] === (int) $me['id']) {
        delete_post($post);
        flash('success', t('editor.deleted'));
    } else {
        flash('error', t('error.forbidden'));
    }
    redirect(url('my-posts.php'));
}

$where  = 'p.user_id = ?';
$params = [(int) $me['id']];
$pager  = paginate(posts_count($where, $params), 10);
$posts  = posts_list($where, $params, 'p.created_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);

view('header', ['pageTitle' => t('nav.my_posts')]);
?>
<div class="container page-head head-with-action">
    <div>
        <p class="eyebrow"><?= e(t('nav.account')) ?></p>
        <h1><?= e(t('nav.my_posts')) ?></h1>
    </div>
    <a class="btn btn-primary" href="<?= e(url('post-edit.php')) ?>"><?= icon('plus') ?> <?= e(t('nav.write')) ?></a>
</div>

<div class="container">
<?php if (!$posts): ?>
    <div class="empty-state">
        <p><?= e(t('my_posts.empty')) ?></p>
        <a class="btn btn-primary" href="<?= e(url('post-edit.php')) ?>"><?= e(t('nav.write')) ?></a>
    </div>
<?php else: ?>
    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(t('editor.title')) ?></th>
                    <th><?= e(t('editor.category')) ?></th>
                    <th><?= e(t('editor.status')) ?></th>
                    <th><?= e(t('table.views')) ?></th>
                    <th><?= e(t('table.date')) ?></th>
                    <th><span class="sr-only"><?= e(t('table.actions')) ?></span></th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($posts as $post): ?>
                <tr>
                    <td><a href="<?= e(url('post.php', ['slug' => $post['slug']])) ?>"><strong><?= e(loc($post, 'title')) ?></strong></a></td>
                    <td><?= e(loc($post, 'category_name')) ?></td>
                    <td><span class="badge badge-<?= e($post['status']) ?>"><?= e(t('status.' . $post['status'])) ?></span></td>
                    <td><?= number_format((int) $post['views']) ?></td>
                    <td><?= e(format_date($post['created_at'])) ?></td>
                    <td class="table-actions">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('post-edit.php', ['id' => $post['id']])) ?>"><?= icon('edit', 15) ?> <?= e(t('action.edit')) ?></a>
                        <form method="post" data-confirm="<?= e(t('confirm.delete')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash', 15) ?> <?= e(t('action.delete')) ?></button>
                        </form>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php view('pagination', ['pager' => $pager]); ?>
<?php endif; ?>
</div>
<?php view('footer'); ?>
