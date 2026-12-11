<?php
/** Admin: every post, with filters and quick actions. */

declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_admin();

if (is_post()) {
    csrf_check();
    $post   = post_by_id((int) input('post_id'));
    $action = input('action');

    if ($post) {
        if ($action === 'delete') {
            delete_post($post);
            flash('success', t('editor.deleted'));
        } elseif ($action === 'toggle_status') {
            $publish = $post['status'] !== 'published';
            $data = ['status' => $publish ? 'published' : 'draft'];
            if ($publish && empty($post['published_at'])) {
                $data['published_at'] = date('Y-m-d H:i:s');
            }
            Database::update('posts', $data, 'id = ?', [(int) $post['id']]);
            flash('success', t('admin.updated'));
        } elseif ($action === 'toggle_featured') {
            Database::update('posts', ['is_featured' => $post['is_featured'] ? 0 : 1], 'id = ?', [(int) $post['id']]);
            flash('success', t('admin.updated'));
        }
    }
    redirect($_SERVER['REQUEST_URI']);
}

$where  = ['1 = 1'];
$params = [];
$status = query('status');
$catId  = (int) query('category');
$q      = mb_substr(query('q'), 0, 100);

if (in_array($status, ['published', 'draft'], true)) {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}
if ($catId) {
    $where[]  = 'p.category_id = ?';
    $params[] = $catId;
}
if ($q !== '') {
    $where[]  = '(p.title_ar LIKE ? OR p.title_en LIKE ?)';
    $like     = '%' . addcslashes($q, '\\%_') . '%';
    $params[] = $like;
    $params[] = $like;
}
$whereSql = implode(' AND ', $where);

$pager = paginate(posts_count($whereSql, $params), 12);
$posts = posts_list($whereSql, $params, 'p.created_at DESC, p.id DESC', $pager['per_page'], $pager['offset']);

view('admin-header', ['pageTitle' => t('admin.posts'), 'active' => 'posts']);
?>
<div class="toolbar">
    <form class="filters" method="get">
        <label class="sr-only" for="f-q"><?= e(t('search.label')) ?></label>
        <input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('search.placeholder')) ?>">
        <label class="sr-only" for="f-status"><?= e(t('editor.status')) ?></label>
        <select id="f-status" name="status">
            <option value=""><?= e(t('admin.all_statuses')) ?></option>
            <option value="published" <?= $status === 'published' ? 'selected' : '' ?>><?= e(t('status.published')) ?></option>
            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>><?= e(t('status.draft')) ?></option>
        </select>
        <label class="sr-only" for="f-cat"><?= e(t('editor.category')) ?></label>
        <select id="f-cat" name="category">
            <option value=""><?= e(t('admin.all_categories')) ?></option>
<?php foreach (categories(false) as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $catId === (int) $cat['id'] ? 'selected' : '' ?>><?= e(loc($cat, 'name')) ?></option>
<?php endforeach; ?>
        </select>
        <button class="btn btn-ghost" type="submit"><?= e(t('admin.filter')) ?></button>
    </form>
    <a class="btn btn-primary" href="<?= e(url('post-edit.php')) ?>"><?= icon('plus') ?> <?= e(t('nav.write')) ?></a>
</div>

<div class="table-wrap card">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(t('editor.title')) ?></th>
                <th><?= e(t('table.author')) ?></th>
                <th><?= e(t('editor.category')) ?></th>
                <th><?= e(t('table.languages')) ?></th>
                <th><?= e(t('editor.status')) ?></th>
                <th><?= e(t('table.views')) ?></th>
                <th><?= e(t('table.date')) ?></th>
                <th><?= e(t('table.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
<?php if (!$posts): ?>
            <tr><td colspan="8" class="muted"><?= e(t('posts.empty')) ?></td></tr>
<?php endif; ?>
<?php foreach ($posts as $post): ?>
            <tr>
                <td>
                    <a href="<?= e(url('post.php', ['slug' => $post['slug']])) ?>"><strong><?= e(loc($post, 'title')) ?></strong></a>
<?php if ($post['is_featured']): ?>
                    <span class="badge badge-featured"><?= e(t('admin.featured')) ?></span>
<?php endif; ?>
                </td>
                <td><?= e($post['author_name']) ?></td>
                <td><?= e(loc($post, 'category_name')) ?></td>
                <td>
                    <span class="badge <?= $post['title_ar'] !== '' ? '' : 'badge-off' ?>">AR</span>
                    <span class="badge <?= $post['title_en'] !== '' ? '' : 'badge-off' ?>">EN</span>
                </td>
                <td><span class="badge badge-<?= e($post['status']) ?>"><?= e(t('status.' . $post['status'])) ?></span></td>
                <td><?= number_format((int) $post['views']) ?></td>
                <td><?= e(format_date($post['created_at'])) ?></td>
                <td class="table-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('post-edit.php', ['id' => $post['id']])) ?>"><?= e(t('action.edit')) ?></a>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                        <button class="btn btn-ghost btn-sm" name="action" value="toggle_status" type="submit"><?= e(t($post['status'] === 'published' ? 'admin.unpublish' : 'admin.publish')) ?></button>
                        <button class="btn btn-ghost btn-sm" name="action" value="toggle_featured" type="submit"><?= e(t($post['is_featured'] ? 'admin.unfeature' : 'admin.feature')) ?></button>
                    </form>
                    <form method="post" data-confirm="<?= e(t('confirm.delete')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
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
