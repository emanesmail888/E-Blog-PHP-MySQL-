<?php
/** Admin: approve, hide and delete comments. */

declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_admin();

if (is_post()) {
    csrf_check();
    $id     = (int) input('comment_id');
    $action = input('action');
    if ($action === 'delete') {
        Database::run('DELETE FROM comments WHERE id = ?', [$id]);
        flash('success', t('admin.deleted'));
    } elseif (in_array($action, ['approved', 'pending'], true)) {
        Database::update('comments', ['status' => $action], 'id = ?', [$id]);
        flash('success', t('admin.updated'));
    }
    redirect($_SERVER['REQUEST_URI']);
}

$status = in_array(query('status'), ['approved', 'pending'], true) ? query('status') : '';
$where  = $status ? 'WHERE m.status = ?' : '';
$params = $status ? [$status] : [];

$pager = paginate((int) Database::value("SELECT COUNT(*) FROM comments m $where", $params), 15);
$comments = Database::all(
    "SELECT m.*, u.name AS user_name, u.email AS user_email, p.slug, p.title_ar, p.title_en
       FROM comments m JOIN users u ON u.id = m.user_id JOIN posts p ON p.id = m.post_id
       $where
      ORDER BY m.created_at DESC, m.id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$pager['per_page'], $pager['offset']])
);

view('admin-header', ['pageTitle' => t('admin.comments'), 'active' => 'comments']);
?>
<div class="toolbar">
    <div class="tabs">
        <a class="<?= $status === '' ? 'is-active' : '' ?>" href="<?= e(url('admin/comments.php')) ?>"><?= e(t('admin.all')) ?></a>
        <a class="<?= $status === 'approved' ? 'is-active' : '' ?>" href="<?= e(url('admin/comments.php', ['status' => 'approved'])) ?>"><?= e(t('status.approved')) ?></a>
        <a class="<?= $status === 'pending' ? 'is-active' : '' ?>" href="<?= e(url('admin/comments.php', ['status' => 'pending'])) ?>"><?= e(t('status.pending')) ?></a>
    </div>
</div>

<div class="table-wrap card">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(t('admin.comment')) ?></th>
                <th><?= e(t('table.author')) ?></th>
                <th><?= e(t('admin.post')) ?></th>
                <th><?= e(t('editor.status')) ?></th>
                <th><?= e(t('table.date')) ?></th>
                <th><?= e(t('table.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
<?php if (!$comments): ?>
            <tr><td colspan="6" class="muted"><?= e(t('comments.empty')) ?></td></tr>
<?php endif; ?>
<?php foreach ($comments as $c): ?>
            <tr>
                <td class="cell-wide"><?= nl2br(e($c['body'])) ?></td>
                <td><?= e($c['user_name']) ?><br><small class="muted" dir="ltr"><?= e($c['user_email']) ?></small></td>
                <td><a href="<?= e(url('post.php', ['slug' => $c['slug']])) ?>#comments"><?= e(loc($c, 'title')) ?></a></td>
                <td><span class="badge badge-<?= e($c['status']) ?>"><?= e(t('status.' . $c['status'])) ?></span></td>
                <td><?= e(format_date($c['created_at'], true)) ?></td>
                <td class="table-actions">
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
<?php if ($c['status'] === 'pending'): ?>
                        <button class="btn btn-primary btn-sm" name="action" value="approved" type="submit"><?= e(t('admin.approve')) ?></button>
<?php else: ?>
                        <button class="btn btn-ghost btn-sm" name="action" value="pending" type="submit"><?= e(t('admin.hide')) ?></button>
<?php endif; ?>
                    </form>
                    <form method="post" data-confirm="<?= e(t('confirm.delete')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                        <button class="btn btn-danger btn-sm" name="action" value="delete" type="submit"><?= e(t('action.delete')) ?></button>
                    </form>
                </td>
            </tr>
<?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php view('pagination', ['pager' => $pager]); ?>
<?php view('admin-footer'); ?>
