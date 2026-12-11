<?php
/** Admin: manage members (role, access, removal). */

declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_admin();

$me = user();

if (is_post()) {
    csrf_check();
    $target = Database::one('SELECT * FROM users WHERE id = ?', [(int) input('user_id')]);
    $action = input('action');

    if (!$target) {
        redirect(url('admin/users.php'));
    }

    // Safety rules: you cannot lock yourself out or remove the last administrator.
    $isSelf     = (int) $target['id'] === (int) $me['id'];
    $adminCount = (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1");
    $lastAdmin  = $target['role'] === 'admin' && (int) $target['is_active'] === 1 && $adminCount <= 1;

    if ($isSelf) {
        flash('error', t('admin.not_yourself'));
    } elseif ($lastAdmin) {
        flash('error', t('account.last_admin'));
    } elseif ($action === 'toggle_role') {
        Database::update('users', ['role' => $target['role'] === 'admin' ? 'user' : 'admin'], 'id = ?', [(int) $target['id']]);
        flash('success', t('admin.updated'));
    } elseif ($action === 'toggle_active') {
        Database::update('users', ['is_active' => $target['is_active'] ? 0 : 1], 'id = ?', [(int) $target['id']]);
        flash('success', t('admin.updated'));
    } elseif ($action === 'delete') {
        foreach (Database::all('SELECT image FROM posts WHERE user_id = ?', [(int) $target['id']]) as $row) {
            Uploader::delete($row['image'], 'post');
        }
        Uploader::delete($target['avatar'], 'avatar');
        Database::run('DELETE FROM users WHERE id = ?', [(int) $target['id']]);
        flash('success', t('admin.deleted'));
    }
    redirect($_SERVER['REQUEST_URI']);
}

$q      = mb_substr(query('q'), 0, 100);
$where  = $q !== '' ? 'WHERE u.name LIKE ? OR u.email LIKE ?' : '';
$like   = '%' . addcslashes($q, '\\%_') . '%';
$params = $q !== '' ? [$like, $like] : [];

$pager = paginate((int) Database::value("SELECT COUNT(*) FROM users u $where", $params), 15);
$users = Database::all(
    "SELECT u.*,
            (SELECT COUNT(*) FROM posts p WHERE p.user_id = u.id)    AS post_count,
            (SELECT COUNT(*) FROM comments m WHERE m.user_id = u.id) AS comment_count
       FROM users u $where
      ORDER BY u.role = 'admin' DESC, u.created_at DESC, u.id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$pager['per_page'], $pager['offset']])
);

view('admin-header', ['pageTitle' => t('admin.users'), 'active' => 'users']);
?>
<div class="toolbar">
    <form class="filters" method="get">
        <label class="sr-only" for="f-q"><?= e(t('search.label')) ?></label>
        <input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.search_users')) ?>">
        <button class="btn btn-ghost" type="submit"><?= e(t('search.button')) ?></button>
    </form>
</div>

<div class="table-wrap card">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(t('form.name')) ?></th>
                <th><?= e(t('admin.role')) ?></th>
                <th><?= e(t('admin.posts')) ?></th>
                <th><?= e(t('admin.comments')) ?></th>
                <th><?= e(t('editor.status')) ?></th>
                <th><?= e(t('admin.joined')) ?></th>
                <th><?= e(t('table.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
<?php foreach ($users as $u): ?>
            <tr>
                <td>
                    <div class="user-cell">
                        <img class="avatar" src="<?= e(avatar_url($u['avatar'])) ?>" alt="" width="36" height="36">
                        <div><strong><?= e($u['name']) ?></strong><br><small class="muted" dir="ltr"><?= e($u['email']) ?></small></div>
                    </div>
                </td>
                <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-featured' : '' ?>"><?= e(t('role.' . $u['role'])) ?></span></td>
                <td><?= (int) $u['post_count'] ?></td>
                <td><?= (int) $u['comment_count'] ?></td>
                <td><span class="badge badge-<?= $u['is_active'] ? 'published' : 'draft' ?>"><?= e(t($u['is_active'] ? 'status.active' : 'status.blocked')) ?></span></td>
                <td><?= e(format_date($u['created_at'])) ?></td>
                <td class="table-actions">
<?php if ((int) $u['id'] === (int) $me['id']): ?>
                    <span class="muted"><?= e(t('admin.you')) ?></span>
<?php else: ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <button class="btn btn-ghost btn-sm" name="action" value="toggle_role" type="submit"><?= e(t($u['role'] === 'admin' ? 'admin.make_user' : 'admin.make_admin')) ?></button>
                        <button class="btn btn-ghost btn-sm" name="action" value="toggle_active" type="submit"><?= e(t($u['is_active'] ? 'admin.block' : 'admin.unblock')) ?></button>
                    </form>
                    <form method="post" data-confirm="<?= e(t('admin.delete_user_confirm')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <button class="btn btn-danger btn-sm" name="action" value="delete" type="submit"><?= e(t('action.delete')) ?></button>
                    </form>
<?php endif; ?>
                </td>
            </tr>
<?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php view('pagination', ['pager' => $pager]); ?>
<?php view('admin-footer'); ?>
