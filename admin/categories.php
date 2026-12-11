<?php
/** Admin: add, edit, hide and delete categories. */

declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_admin();

$editing = (int) query('edit') ? Database::one('SELECT * FROM categories WHERE id = ?', [(int) query('edit')]) : null;
$errors  = [];

if (is_post()) {
    csrf_check();
    $action = input('action');

    if ($action === 'delete') {
        $id = (int) input('category_id');
        if ((int) Database::value('SELECT COUNT(*) FROM posts WHERE category_id = ?', [$id]) > 0) {
            flash('error', t('admin.category_in_use'));
        } else {
            Database::run('DELETE FROM categories WHERE id = ?', [$id]);
            flash('success', t('admin.deleted'));
        }
        redirect(url('admin/categories.php'));
    }

    if ($action === 'save') {
        $id     = (int) input('category_id');
        $nameAr = mb_substr(input('name_ar'), 0, 100);
        $nameEn = mb_substr(input('name_en'), 0, 100);
        $color  = input('color');

        if ($nameAr === '' || $nameEn === '') {
            $errors['name'] = t('admin.category_names_required');
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#C2410C';
        }

        if (!$errors) {
            $data = [
                'name_ar'    => $nameAr,
                'name_en'    => $nameEn,
                'color'      => $color,
                'sort_order' => (int) input('sort_order'),
                'is_active'  => isset($_POST['is_active']) ? 1 : 0,
            ];
            if ($id) {
                Database::update('categories', $data, 'id = ?', [$id]);
            } else {
                $data['slug'] = unique_slug('categories', slugify($nameEn));
                Database::insert('categories', $data);
            }
            flash('success', t('admin.saved'));
            redirect(url('admin/categories.php'));
        }
    }
}

$cats = categories(false);
$f = [
    'id'         => $editing['id'] ?? 0,
    'name_ar'    => old('name_ar', $editing['name_ar'] ?? ''),
    'name_en'    => old('name_en', $editing['name_en'] ?? ''),
    'color'      => old('color', $editing['color'] ?? '#C2410C'),
    'sort_order' => old('sort_order', (string) ($editing['sort_order'] ?? count($cats) + 1)),
    'is_active'  => is_post() ? isset($_POST['is_active']) : (bool) ($editing['is_active'] ?? true),
];

view('admin-header', ['pageTitle' => t('admin.categories'), 'active' => 'categories']);
?>
<div class="admin-cols admin-cols-form">
    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(t('admin.name_ar')) ?></th>
                    <th><?= e(t('admin.name_en')) ?></th>
                    <th><?= e(t('admin.posts')) ?></th>
                    <th><?= e(t('editor.status')) ?></th>
                    <th><?= e(t('table.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
<?php foreach ($cats as $cat): ?>
                <tr>
                    <td><span class="dot" style="background: <?= e($cat['color']) ?>"></span> <span lang="ar" dir="rtl"><?= e($cat['name_ar']) ?></span></td>
                    <td><span lang="en" dir="ltr"><?= e($cat['name_en']) ?></span></td>
                    <td><?= (int) Database::value('SELECT COUNT(*) FROM posts WHERE category_id = ?', [(int) $cat['id']]) ?></td>
                    <td><span class="badge badge-<?= $cat['is_active'] ? 'published' : 'draft' ?>"><?= e(t($cat['is_active'] ? 'status.active' : 'status.hidden')) ?></span></td>
                    <td class="table-actions">
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/categories.php', ['edit' => $cat['id']])) ?>"><?= e(t('action.edit')) ?></a>
                        <form method="post" data-confirm="<?= e(t('confirm.delete')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit"><?= e(t('action.delete')) ?></button>
                        </form>
                    </td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form class="card" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="category_id" value="<?= (int) $f['id'] ?>">
        <h2><?= e($f['id'] ? t('admin.edit_category') : t('admin.add_category')) ?></h2>
<?php if (isset($errors['name'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['name']) ?></div>
<?php endif; ?>
        <div class="field">
            <label for="name_ar"><?= e(t('admin.name_ar')) ?></label>
            <input id="name_ar" type="text" name="name_ar" required maxlength="100" lang="ar" dir="rtl" value="<?= e($f['name_ar']) ?>">
        </div>
        <div class="field">
            <label for="name_en"><?= e(t('admin.name_en')) ?></label>
            <input id="name_en" type="text" name="name_en" required maxlength="100" lang="en" dir="ltr" value="<?= e($f['name_en']) ?>">
        </div>
        <div class="field-row">
            <div class="field">
                <label for="color"><?= e(t('admin.color')) ?></label>
                <input id="color" type="color" name="color" value="<?= e($f['color']) ?>">
            </div>
            <div class="field">
                <label for="sort_order"><?= e(t('admin.sort_order')) ?></label>
                <input id="sort_order" type="number" name="sort_order" min="0" max="999" value="<?= e($f['sort_order']) ?>">
            </div>
        </div>
        <label class="checkbox"><input type="checkbox" name="is_active" value="1" <?= $f['is_active'] ? 'checked' : '' ?>> <?= e(t('admin.category_visible')) ?></label>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= e(t('action.save')) ?></button>
<?php if ($f['id']): ?>
            <a class="btn btn-ghost" href="<?= e(url('admin/categories.php')) ?>"><?= e(t('action.cancel')) ?></a>
<?php endif; ?>
        </div>
    </form>
</div>
<?php view('admin-footer'); ?>
