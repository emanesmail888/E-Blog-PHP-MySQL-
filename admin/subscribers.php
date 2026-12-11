<?php
/** Admin: newsletter subscribers, with CSV export. */

declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_admin();

if (is_post()) {
    csrf_check();
    Database::run('DELETE FROM subscribers WHERE id = ?', [(int) input('subscriber_id')]);
    flash('success', t('admin.deleted'));
    redirect(url('admin/subscribers.php'));
}

if (query('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['email', 'subscribed_at']);
    foreach (Database::all('SELECT email, created_at FROM subscribers ORDER BY created_at DESC') as $row) {
        fputcsv($out, [$row['email'], $row['created_at']]);
    }
    exit;
}

$pager = paginate((int) Database::value('SELECT COUNT(*) FROM subscribers'), 25);
$subs  = Database::all(
    'SELECT * FROM subscribers ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?',
    [$pager['per_page'], $pager['offset']]
);

view('admin-header', ['pageTitle' => t('admin.subscribers'), 'active' => 'subscribers']);
?>
<div class="toolbar">
    <p class="muted"><?= e(t('admin.subscribers_n', ['n' => $pager['total']])) ?></p>
    <a class="btn btn-ghost" href="<?= e(url('admin/subscribers.php', ['export' => 'csv'])) ?>"><?= e(t('admin.export_csv')) ?></a>
</div>
<div class="table-wrap card">
    <table class="table">
        <thead>
            <tr>
                <th><?= e(t('form.email')) ?></th>
                <th><?= e(t('table.date')) ?></th>
                <th><?= e(t('table.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
<?php if (!$subs): ?>
            <tr><td colspan="3" class="muted"><?= e(t('admin.no_subscribers')) ?></td></tr>
<?php endif; ?>
<?php foreach ($subs as $s): ?>
            <tr>
                <td dir="ltr"><?= e($s['email']) ?></td>
                <td><?= e(format_date($s['created_at'], true)) ?></td>
                <td class="table-actions">
                    <form method="post" data-confirm="<?= e(t('confirm.delete')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="subscriber_id" value="<?= (int) $s['id'] ?>">
                        <button class="btn btn-danger btn-sm" type="submit"><?= e(t('action.delete')) ?></button>
                    </form>
                </td>
            </tr>
<?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php view('pagination', ['pager' => $pager]); ?>
<?php view('admin-footer'); ?>
