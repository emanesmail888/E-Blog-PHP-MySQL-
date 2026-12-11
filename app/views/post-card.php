<?php
/**
 * One post in a grid. Expects $post (row from POST_SELECT); optional $variant.
 */
$variant  = $variant ?? 'card';
$postUrl  = url('post.php', ['slug' => $post['slug']]);
$title    = loc($post, 'title');
$summary  = loc($post, 'excerpt') ?: excerpt(loc($post, 'body'), 150);
$imageUrl = post_image_url($post['image']);
?>
<article class="post-card post-card-<?= e($variant) ?>" style="--cat: <?= e($post['category_color']) ?>">
    <a class="post-card-media" href="<?= e($postUrl) ?>" tabindex="-1" aria-hidden="true">
<?php if ($imageUrl): ?>
        <img src="<?= e($imageUrl) ?>" alt="" loading="lazy" decoding="async" width="800" height="450">
<?php else: ?>
        <span class="post-card-placeholder"><?= e(mb_substr($title, 0, 1)) ?></span>
<?php endif; ?>
    </a>
    <div class="post-card-body">
        <a class="chip" href="<?= e(url('category.php', ['slug' => $post['category_slug']])) ?>"><?= e(loc($post, 'category_name')) ?></a>
        <h3 class="post-card-title"><a href="<?= e($postUrl) ?>"><?= e($title) ?></a></h3>
        <p class="post-card-excerpt"><?= e($summary) ?></p>
        <div class="post-meta">
            <span><?= icon('user', 15) ?> <a href="<?= e(url('author.php', ['id' => $post['user_id']])) ?>"><?= e($post['author_name']) ?></a></span>
            <span><?= icon('calendar', 15) ?> <time datetime="<?= e(date('c', strtotime($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date($post['published_at'] ?? $post['created_at'])) ?></time></span>
            <span><?= icon('clock', 15) ?> <?= e(t('post.read_time', ['n' => reading_time(loc($post, 'body'))])) ?></span>
        </div>
        <div class="post-card-foot">
            <span class="rating-inline"><?= stars($post['rating_avg'] !== null ? (float) $post['rating_avg'] : 0) ?>
                <small>(<?= (int) $post['rating_count'] ?>)</small></span>
            <span class="muted"><?= icon('comment', 15) ?> <?= (int) $post['comment_count'] ?></span>
            <span class="muted"><?= icon('eye', 15) ?> <?= number_format((int) $post['views']) ?></span>
        </div>
    </div>
</article>
