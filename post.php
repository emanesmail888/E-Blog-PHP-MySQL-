<?php
/** A single post: article, rating, bookmark, share, related posts, comments. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$post = post_by_slug(query('slug'));
$me   = user();

// Drafts are visible only to their author and to admins.
$canManage = $post && $me && (is_admin() || (int) $post['user_id'] === (int) $me['id']);
if (!$post || ($post['status'] !== 'published' && !$canManage)) {
    not_found();
}

$postId  = (int) $post['id'];
$postUrl = url('post.php', ['slug' => $post['slug']]);

// ------------------------------------------------------------- actions
if (is_post()) {
    csrf_check();
    require_login();
    $me     = user();
    $action = input('action');

    if ($action === 'comment') {
        $body = input('body');
        if (mb_strlen($body) < 2 || mb_strlen($body) > 2000) {
            flash('error', t('comments.invalid'));
        } else {
            $moderated = (bool) config('blog.moderate_comments') && !is_admin();
            Database::insert('comments', [
                'post_id' => $postId,
                'user_id' => (int) $me['id'],
                'body'    => $body,
                'status'  => $moderated ? 'pending' : 'approved',
            ]);
            flash('success', t($moderated ? 'comments.pending' : 'comments.added'));
        }
        redirect($postUrl . '#comments');
    }

    if ($action === 'delete_comment') {
        $comment = Database::one('SELECT * FROM comments WHERE id = ? AND post_id = ?', [(int) input('comment_id'), $postId]);
        if ($comment && (is_admin() || (int) $comment['user_id'] === (int) $me['id'])) {
            Database::run('DELETE FROM comments WHERE id = ?', [(int) $comment['id']]);
            flash('success', t('comments.deleted'));
        }
        redirect($postUrl . '#comments');
    }

    if ($action === 'rate') {
        $rating = (int) input('rating');
        if ($rating >= 1 && $rating <= 5) {
            Database::run(
                'INSERT INTO ratings (post_id, user_id, rating) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE rating = VALUES(rating)',
                [$postId, (int) $me['id'], $rating]
            );
            flash('success', t('rating.saved'));
        }
        redirect($postUrl . '#rate');
    }

    if ($action === 'bookmark') {
        $exists = Database::value('SELECT 1 FROM bookmarks WHERE user_id = ? AND post_id = ?', [(int) $me['id'], $postId]);
        if ($exists) {
            Database::run('DELETE FROM bookmarks WHERE user_id = ? AND post_id = ?', [(int) $me['id'], $postId]);
            flash('info', t('bookmarks.removed'));
        } else {
            Database::run('INSERT IGNORE INTO bookmarks (user_id, post_id) VALUES (?, ?)', [(int) $me['id'], $postId]);
            flash('success', t('bookmarks.added'));
        }
        redirect($postUrl);
    }

    redirect($postUrl);
}

// -------------------------------------------- count a view once a session
if ($post['status'] === 'published' && empty($_SESSION['viewed'][$postId])) {
    Database::run('UPDATE posts SET views = views + 1 WHERE id = ?', [$postId]);
    $_SESSION['viewed'][$postId] = true;
    $post['views']++;
}

// ----------------------------------------------------------------- data
$title   = loc($post, 'title');
$body    = loc($post, 'body');
$summary = loc($post, 'excerpt') ?: excerpt($body, 170);
$tags    = post_tags($postId);
$image   = post_image_url($post['image']);

$myRating   = $me ? (int) Database::value('SELECT rating FROM ratings WHERE post_id = ? AND user_id = ?', [$postId, (int) $me['id']]) : 0;
$bookmarked = $me ? (bool) Database::value('SELECT 1 FROM bookmarks WHERE user_id = ? AND post_id = ?', [(int) $me['id'], $postId]) : false;

$related = posts_list(
    POST_VISIBLE . ' AND p.category_id = ? AND p.id <> ?',
    [(int) $post['category_id'], $postId],
    'p.published_at DESC',
    3
);

$pager = paginate(
    (int) Database::value("SELECT COUNT(*) FROM comments WHERE post_id = ? AND status = 'approved'", [$postId]),
    (int) config('blog.comments_per_page')
);
$comments = Database::all(
    "SELECT m.*, u.name AS user_name, u.avatar AS user_avatar, u.role AS user_role
       FROM comments m JOIN users u ON u.id = m.user_id
      WHERE m.post_id = ? AND m.status = 'approved'
      ORDER BY m.created_at DESC, m.id DESC
      LIMIT ? OFFSET ?",
    [$postId, $pager['per_page'], $pager['offset']]
);

$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$absolute = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $postUrl;

// The article is shown in the reader's language when a translation exists.
$shownLang = trim((string) $post['body_' . LANG]) !== '' ? LANG : other_lang();

view('header', [
    'pageTitle'       => $title,
    'pageDescription' => $summary,
    'pageImage'       => $image ? $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $image : null,
    'activeNav'       => 'cat-' . $post['category_id'],
]);
?>
<article class="article" style="--cat: <?= e($post['category_color']) ?>">
    <header class="container article-head">
<?php if ($post['status'] !== 'published'): ?>
        <div class="alert alert-info"><?= e(t('post.draft_notice')) ?></div>
<?php endif; ?>
        <a class="chip" href="<?= e(url('category.php', ['slug' => $post['category_slug']])) ?>"><?= e(loc($post, 'category_name')) ?></a>
        <h1 lang="<?= e($shownLang) ?>" dir="<?= $shownLang === 'ar' ? 'rtl' : 'ltr' ?>"><?= e($title) ?></h1>
        <p class="article-lead" lang="<?= e($shownLang) ?>" dir="<?= $shownLang === 'ar' ? 'rtl' : 'ltr' ?>"><?= e($summary) ?></p>

        <div class="article-meta">
            <a class="author-chip" href="<?= e(url('author.php', ['id' => $post['user_id']])) ?>">
                <img class="avatar" src="<?= e(avatar_url($post['author_avatar'])) ?>" alt="" width="40" height="40">
                <span><?= e($post['author_name']) ?></span>
            </a>
            <span><?= icon('calendar', 16) ?> <time datetime="<?= e(date('c', strtotime($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date($post['published_at'] ?? $post['created_at'])) ?></time></span>
            <span><?= icon('clock', 16) ?> <?= e(t('post.read_time', ['n' => reading_time($body)])) ?></span>
            <span><?= icon('eye', 16) ?> <?= e(t('post.views', ['n' => number_format((int) $post['views'])])) ?></span>
            <span class="rating-inline"><?= stars($post['rating_avg'] !== null ? (float) $post['rating_avg'] : 0) ?>
                <small><?= $post['rating_avg'] !== null ? e(number_format((float) $post['rating_avg'], 1)) : '–' ?> (<?= (int) $post['rating_count'] ?>)</small></span>
        </div>

<?php if ($canManage): ?>
        <div class="owner-bar">
            <a class="btn btn-ghost btn-sm" href="<?= e(url('post-edit.php', ['id' => $postId])) ?>"><?= icon('edit', 16) ?> <?= e(t('post.edit')) ?></a>
        </div>
<?php endif; ?>
    </header>

<?php if ($image): ?>
    <div class="container article-cover">
        <img src="<?= e($image) ?>" alt="<?= e($title) ?>" width="1600" height="900" decoding="async">
    </div>
<?php endif; ?>

    <div class="container article-layout">
        <div class="article-main">
<?php if ($shownLang !== LANG): ?>
            <p class="notice"><?= e(t('post.untranslated')) ?></p>
<?php endif; ?>
            <div class="prose" lang="<?= e($shownLang) ?>" dir="<?= $shownLang === 'ar' ? 'rtl' : 'ltr' ?>">
                <?= $body /* cleaned by clean_html() when it was saved */ ?>
            </div>

<?php if ($tags): ?>
            <div class="tag-cloud article-tags">
<?php foreach ($tags as $tag): ?>
                <a class="tag" href="<?= e(url('tag.php', ['slug' => $tag['slug']])) ?>">#<?= e($tag['name']) ?></a>
<?php endforeach; ?>
            </div>
<?php endif; ?>

            <section class="action-bar" id="rate">
                <form method="post" class="rate-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="rate">
                    <span class="action-label"><?= e($myRating ? t('rating.yours') : t('rating.prompt')) ?></span>
                    <span class="rate-stars" data-current="<?= $myRating ?>">
<?php for ($i = 1; $i <= 5; $i++): ?>
                        <button type="submit" name="rating" value="<?= $i ?>" class="<?= $i <= $myRating ? 'is-on' : '' ?>"
                                aria-label="<?= e(t('rating.give', ['n' => $i])) ?>">★</button>
<?php endfor; ?>
                    </span>
                </form>

                <div class="action-buttons">
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="bookmark">
                        <button class="btn btn-ghost btn-sm <?= $bookmarked ? 'is-on' : '' ?>" type="submit">
                            <?= icon('bookmark', 16) ?> <?= e(t($bookmarked ? 'bookmarks.saved' : 'bookmarks.save')) ?>
                        </button>
                    </form>
                    <button class="btn btn-ghost btn-sm" type="button" data-copy="<?= e($absolute) ?>"
                            data-copied="<?= e(t('share.copied')) ?>"><?= icon('share', 16) ?> <span><?= e(t('share.copy')) ?></span></button>
                    <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener"
                       href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($absolute)) ?>">Facebook</a>
                    <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener"
                       href="https://wa.me/?text=<?= e(rawurlencode($title . ' ' . $absolute)) ?>">WhatsApp</a>
                    <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener"
                       href="https://twitter.com/intent/tweet?text=<?= e(rawurlencode($title)) ?>&amp;url=<?= e(rawurlencode($absolute)) ?>">X</a>
                </div>
            </section>

            <section class="comments" id="comments">
                <h2><?= e(t('comments.title')) ?> <span class="count"><?= $pager['total'] ?></span></h2>

<?php if ($me): ?>
                <form method="post" class="comment-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="comment">
                    <img class="avatar" src="<?= e(avatar_url($me['avatar'])) ?>" alt="" width="40" height="40">
                    <div>
                        <label class="sr-only" for="comment-body"><?= e(t('comments.placeholder')) ?></label>
                        <textarea id="comment-body" name="body" rows="3" required minlength="2" maxlength="2000"
                                  placeholder="<?= e(t('comments.placeholder')) ?>"></textarea>
                        <button class="btn btn-primary btn-sm" type="submit"><?= e(t('comments.submit')) ?></button>
                    </div>
                </form>
<?php else: ?>
                <p class="notice"><a href="<?= e(url('login.php', ['next' => $postUrl . '#comments'])) ?>"><?= e(t('comments.login')) ?></a></p>
<?php endif; ?>

<?php if (!$comments): ?>
                <p class="muted"><?= e(t('comments.empty')) ?></p>
<?php endif; ?>
                <ul class="comment-list">
<?php foreach ($comments as $c): ?>
                    <li class="comment">
                        <img class="avatar" src="<?= e(avatar_url($c['user_avatar'])) ?>" alt="" width="40" height="40">
                        <div class="comment-body">
                            <div class="comment-head">
                                <a href="<?= e(url('author.php', ['id' => $c['user_id']])) ?>"><strong><?= e($c['user_name']) ?></strong></a>
<?php if ($c['user_role'] === 'admin'): ?>
                                <span class="badge"><?= e(t('role.admin')) ?></span>
<?php endif; ?>
                                <time class="muted" datetime="<?= e(date('c', strtotime($c['created_at']))) ?>"><?= e(format_date($c['created_at'], true)) ?></time>
                            </div>
                            <p><?= nl2br(e($c['body'])) ?></p>
<?php if ($me && (is_admin() || (int) $c['user_id'] === (int) $me['id'])): ?>
                            <form method="post" data-confirm="<?= e(t('confirm.delete')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_comment">
                                <input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                                <button class="link-danger" type="submit"><?= e(t('action.delete')) ?></button>
                            </form>
<?php endif; ?>
                        </div>
                    </li>
<?php endforeach; ?>
                </ul>
                <?php view('pagination', ['pager' => $pager]); ?>
            </section>
        </div>

        <aside class="article-aside">
            <section class="widget author-box">
                <img class="avatar avatar-lg" src="<?= e(avatar_url($post['author_avatar'])) ?>" alt="" width="64" height="64">
                <p class="eyebrow"><?= e(t('author.eyebrow')) ?></p>
                <h2><a href="<?= e(url('author.php', ['id' => $post['user_id']])) ?>"><?= e($post['author_name']) ?></a></h2>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('author.php', ['id' => $post['user_id']])) ?>"><?= e(t('author.all_posts')) ?></a>
            </section>

<?php if ($related): ?>
            <section class="widget">
                <h2 class="widget-title"><?= e(t('post.related')) ?></h2>
                <ul class="related-list">
<?php foreach ($related as $r): ?>
                    <li>
                        <a href="<?= e(url('post.php', ['slug' => $r['slug']])) ?>">
<?php if ($r['image']): ?>
                            <img src="<?= e(post_image_url($r['image'])) ?>" alt="" loading="lazy" width="96" height="64">
<?php endif; ?>
                            <span><?= e(loc($r, 'title')) ?></span>
                        </a>
                    </li>
<?php endforeach; ?>
                </ul>
            </section>
<?php endif; ?>
        </aside>
    </div>
</article>
<?php view('footer'); ?>
