<?php
/**
 * Data access for posts, categories and tags.
 */

declare(strict_types=1);

/** SELECT used everywhere a post is listed: one query, no N+1 lookups. */
const POST_SELECT = "
    SELECT p.*,
           c.slug    AS category_slug,
           c.name_ar AS category_name_ar,
           c.name_en AS category_name_en,
           c.color   AS category_color,
           u.name    AS author_name,
           u.avatar  AS author_avatar,
           (SELECT ROUND(AVG(r.rating), 1) FROM ratings r WHERE r.post_id = p.id) AS rating_avg,
           (SELECT COUNT(*) FROM ratings r WHERE r.post_id = p.id)                AS rating_count,
           (SELECT COUNT(*) FROM comments m
             WHERE m.post_id = p.id AND m.status = 'approved')                    AS comment_count
      FROM posts p
      JOIN categories c ON c.id = p.category_id
      JOIN users u      ON u.id = p.user_id
";

/** Condition for posts visitors may see. */
const POST_VISIBLE = "p.status = 'published' AND c.is_active = 1";

/**
 * @return array<int, array<string, mixed>>
 */
function posts_list(string $where = POST_VISIBLE, array $params = [], string $order = 'p.published_at DESC, p.id DESC', int $limit = 10, int $offset = 0): array
{
    $params[] = $limit;
    $params[] = $offset;
    return Database::all(POST_SELECT . " WHERE $where ORDER BY $order LIMIT ? OFFSET ?", $params);
}

function posts_count(string $where = POST_VISIBLE, array $params = []): int
{
    return (int) Database::value(
        "SELECT COUNT(*) FROM posts p JOIN categories c ON c.id = p.category_id WHERE $where",
        $params
    );
}

function post_by_slug(string $slug): ?array
{
    return Database::one(POST_SELECT . ' WHERE p.slug = ?', [$slug]);
}

function post_by_id(int $id): ?array
{
    return Database::one(POST_SELECT . ' WHERE p.id = ?', [$id]);
}

/** @return array<int, array<string, mixed>> tags attached to one post */
function post_tags(int $postId): array
{
    return Database::all(
        'SELECT t.* FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = ? ORDER BY t.name',
        [$postId]
    );
}

/** Active categories with their published-post counts (cached per request). */
function categories(bool $onlyActive = true): array
{
    static $cache = [];
    $key = (int) $onlyActive;
    if (!isset($cache[$key])) {
        $cache[$key] = Database::all(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.status = 'published') AS post_count
               FROM categories c "
            . ($onlyActive ? 'WHERE c.is_active = 1 ' : '')
            . 'ORDER BY c.sort_order, c.id'
        );
    }
    return $cache[$key];
}

/** Most used tags, for the sidebar cloud. */
function popular_tags(int $limit = 14): array
{
    return Database::all(
        "SELECT t.name, t.slug, COUNT(*) AS uses
           FROM tags t
           JOIN post_tags pt ON pt.tag_id = t.id
           JOIN posts p      ON p.id = pt.post_id AND p.status = 'published'
          GROUP BY t.id, t.name, t.slug
          ORDER BY uses DESC, t.name
          LIMIT ?",
        [$limit]
    );
}

/** Make a slug unique inside a table by appending -2, -3 ... */
function unique_slug(string $table, string $base, ?int $ignoreId = null): string
{
    $base = $base !== '' ? $base : 'item';
    $slug = $base;
    $n = 1;
    while (true) {
        $existing = Database::value("SELECT id FROM `$table` WHERE slug = ?", [$slug]);
        if ($existing === null || (int) $existing === $ignoreId) {
            return $slug;
        }
        $slug = $base . '-' . (++$n);
    }
}

/** Replace a post's tags from a comma-separated string. */
function sync_post_tags(int $postId, string $csv): void
{
    $names = array_slice(array_unique(array_filter(array_map(
        static fn ($n) => mb_substr(trim($n), 0, 50),
        preg_split('/[,،]+/u', $csv) ?: []
    ))), 0, 10);

    Database::run('DELETE FROM post_tags WHERE post_id = ?', [$postId]);

    foreach ($names as $name) {
        $slug = slugify($name);
        if ($slug === '') {
            continue;
        }
        $tagId = Database::value('SELECT id FROM tags WHERE slug = ?', [$slug]);
        if ($tagId === null) {
            $tagId = Database::insert('tags', ['name' => $name, 'slug' => $slug]);
        }
        Database::run('INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)', [$postId, (int) $tagId]);
    }

    // Drop tags that no post uses any more.
    Database::run('DELETE FROM tags WHERE id NOT IN (SELECT tag_id FROM post_tags)');
}

/** Delete a post and its cover image. */
function delete_post(array $post): void
{
    Database::run('DELETE FROM posts WHERE id = ?', [(int) $post['id']]);
    Uploader::delete($post['image'] ?? null, 'post');
    Database::run('DELETE FROM tags WHERE id NOT IN (SELECT tag_id FROM post_tags)');
}
