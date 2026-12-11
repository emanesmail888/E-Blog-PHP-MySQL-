<?php $__flashes = flashes(); ?>
<?php if ($__flashes): ?>
<div class="container flash-stack" role="status" aria-live="polite">
<?php foreach ($__flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
