<?php
/** Expects $pager from paginate(). */
if ($pager['pages'] <= 1) {
    return;
}
$current = $pager['page'];
$last    = $pager['pages'];
$window  = array_filter(
    range(1, $last),
    static fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 2
);
?>
<nav class="pagination" aria-label="<?= e(t('pager.label')) ?>">
<?php if ($current > 1): ?>
    <a href="<?= e(page_url($current - 1)) ?>" rel="prev"><?= e(t('pager.prev')) ?></a>
<?php endif; ?>
<?php $previous = 0; foreach ($window as $p): ?>
<?php if ($p - $previous > 1): ?>
    <span class="pagination-gap">…</span>
<?php endif; ?>
<?php if ($p === $current): ?>
    <span class="is-current" aria-current="page"><?= $p ?></span>
<?php else: ?>
    <a href="<?= e(page_url($p)) ?>"><?= $p ?></a>
<?php endif; ?>
<?php $previous = $p; endforeach; ?>
<?php if ($current < $last): ?>
    <a href="<?= e(page_url($current + 1)) ?>" rel="next"><?= e(t('pager.next')) ?></a>
<?php endif; ?>
</nav>
