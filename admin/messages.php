<?php
/** Admin: messages sent through the contact form. */

declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require_admin();

if (is_post()) {
    csrf_check();
    $id     = (int) input('message_id');
    $action = input('action');
    if ($action === 'delete') {
        Database::run('DELETE FROM messages WHERE id = ?', [$id]);
        flash('success', t('admin.deleted'));
    } elseif ($action === 'toggle_read') {
        Database::run('UPDATE messages SET is_read = 1 - is_read WHERE id = ?', [$id]);
    }
    redirect($_SERVER['REQUEST_URI']);
}

$pager = paginate((int) Database::value('SELECT COUNT(*) FROM messages'), 12);
$messages = Database::all(
    'SELECT * FROM messages ORDER BY is_read, created_at DESC, id DESC LIMIT ? OFFSET ?',
    [$pager['per_page'], $pager['offset']]
);

view('admin-header', ['pageTitle' => t('admin.messages'), 'active' => 'messages']);
?>
<?php if (!$messages): ?>
<div class="empty-state"><p><?= e(t('admin.no_messages')) ?></p></div>
<?php endif; ?>
<div class="message-list">
<?php foreach ($messages as $m): ?>
    <article class="card message <?= $m['is_read'] ? '' : 'is-unread' ?>">
        <header>
            <div>
                <h2><?= e($m['subject']) ?></h2>
                <p class="muted"><?= e($m['name']) ?> · <a href="mailto:<?= e($m['email']) ?>" dir="ltr"><?= e($m['email']) ?></a> · <?= e(format_date($m['created_at'], true)) ?></p>
            </div>
<?php if (!$m['is_read']): ?>
            <span class="badge badge-featured"><?= e(t('admin.new')) ?></span>
<?php endif; ?>
        </header>
        <p><?= nl2br(e($m['message'])) ?></p>
        <footer class="table-actions">
            <a class="btn btn-primary btn-sm" href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $m['subject'])) ?>"><?= icon('mail', 15) ?> <?= e(t('admin.reply')) ?></a>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
                <button class="btn btn-ghost btn-sm" name="action" value="toggle_read" type="submit"><?= e(t($m['is_read'] ? 'admin.mark_unread' : 'admin.mark_read')) ?></button>
            </form>
            <form method="post" data-confirm="<?= e(t('confirm.delete')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
                <button class="btn btn-danger btn-sm" name="action" value="delete" type="submit"><?= e(t('action.delete')) ?></button>
            </form>
        </footer>
    </article>
<?php endforeach; ?>
</div>
<?php view('pagination', ['pager' => $pager]); ?>
<?php view('admin-footer'); ?>
