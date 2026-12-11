<?php
$popular = posts_list(POST_VISIBLE, [], 'p.views DESC, p.id DESC', 4);
$tags    = popular_tags();
?>
<aside class="sidebar" aria-label="<?= e(t('sidebar.label')) ?>">
    <section class="widget">
        <h2 class="widget-title"><?= e(t('sidebar.popular')) ?></h2>
        <ol class="rank-list">
<?php foreach ($popular as $i => $p): ?>
            <li>
                <span class="rank-num"><?= $i + 1 ?></span>
                <div>
                    <a href="<?= e(url('post.php', ['slug' => $p['slug']])) ?>"><?= e(loc($p, 'title')) ?></a>
                    <small><?= e(format_date($p['published_at'])) ?> · <?= e(t('post.views', ['n' => number_format((int) $p['views'])])) ?></small>
                </div>
            </li>
<?php endforeach; ?>
        </ol>
    </section>

    <section class="widget">
        <h2 class="widget-title"><?= e(t('sidebar.categories')) ?></h2>
        <ul class="cat-list">
<?php foreach (categories() as $cat): ?>
            <li>
                <a href="<?= e(url('category.php', ['slug' => $cat['slug']])) ?>">
                    <span class="dot" style="background: <?= e($cat['color']) ?>"></span>
                    <?= e(loc($cat, 'name')) ?>
                </a>
                <span class="count"><?= (int) $cat['post_count'] ?></span>
            </li>
<?php endforeach; ?>
        </ul>
    </section>

<?php if ($tags): ?>
    <section class="widget">
        <h2 class="widget-title"><?= e(t('sidebar.tags')) ?></h2>
        <div class="tag-cloud">
<?php foreach ($tags as $tag): ?>
            <a class="tag" href="<?= e(url('tag.php', ['slug' => $tag['slug']])) ?>">#<?= e($tag['name']) ?></a>
<?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

    <section class="widget widget-accent">
        <h2 class="widget-title"><?= e(t('newsletter.title')) ?></h2>
        <p><?= e(t('newsletter.text')) ?></p>
        <form class="stack-form" action="<?= e(url('subscribe.php')) ?>" method="post">
            <?= csrf_field() ?>
            <label class="sr-only" for="side-email"><?= e(t('form.email')) ?></label>
            <input id="side-email" type="email" name="email" required maxlength="190" placeholder="name@example.com" dir="ltr">
            <button class="btn btn-primary btn-block" type="submit"><?= e(t('newsletter.button')) ?></button>
        </form>
    </section>
</aside>
