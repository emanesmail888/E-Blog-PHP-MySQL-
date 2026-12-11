<?php
/** Listing used by category, tag, search, author and bookmarks pages. Expects $posts, $pager, $emptyText. */
?>
<?php if (!$posts): ?>
    <div class="empty-state">
        <p><?= e($emptyText ?? t('posts.empty')) ?></p>
        <a class="btn btn-ghost" href="<?= e(url()) ?>"><?= e(t('nav.back_home')) ?></a>
    </div>
<?php else: ?>
    <div class="post-grid">
<?php foreach ($posts as $post): ?>
        <?php view('post-card', ['post' => $post]); ?>
<?php endforeach; ?>
    </div>
    <?php view('pagination', ['pager' => $pager]); ?>
<?php endif; ?>
