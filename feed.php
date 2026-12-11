<?php
/** RSS 2.0 feed of the latest posts in the current language. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$origin = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$posts  = posts_list(POST_VISIBLE, [], 'p.published_at DESC, p.id DESC', 20);

header('Content-Type: application/rss+xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0">
<channel>
    <title><?= e(site_name()) ?></title>
    <link><?= e($origin . url()) ?></link>
    <description><?= e(pick(config('app.tagline'))) ?></description>
    <language><?= e(LANG) ?></language>
<?php foreach ($posts as $post): ?>
    <item>
        <title><?= e(loc($post, 'title')) ?></title>
        <link><?= e($origin . url('post.php', ['slug' => $post['slug']])) ?></link>
        <guid isPermaLink="false">post-<?= (int) $post['id'] ?></guid>
        <pubDate><?= e(date(DATE_RSS, strtotime($post['published_at']))) ?></pubDate>
        <category><?= e(loc($post, 'category_name')) ?></category>
        <description><?= e(loc($post, 'excerpt') ?: excerpt(loc($post, 'body'), 240)) ?></description>
    </item>
<?php endforeach; ?>
</channel>
</rss>
