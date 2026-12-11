<?php
/**
 * General-purpose helpers: escaping, URLs, translation, formatting.
 */

declare(strict_types=1);

// ---------------------------------------------------------------- basics

/** Read a config value with dot notation, e.g. config('blog.posts_per_page'). */
function config(string $path, mixed $default = null): mixed
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $path) as $key) {
        if (!is_array($value) || !array_key_exists($key, $value)) {
            return $default;
        }
        $value = $value[$key];
    }
    return $value;
}

/** Escape text for safe output inside HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a URL inside the site: url('post.php', ['slug' => 'x']). */
function url(string $path = '', array $params = []): string
{
    $url = BASE_URL . '/' . ltrim($path, '/');
    return $params ? $url . '?' . http_build_query($params) : $url;
}

/** URL of a static file, with a version suffix so browsers pick up changes. */
function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $ver  = is_file($file) ? (string) filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $ver;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed string from $_POST. */
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Trimmed string from $_GET. */
function query(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Show the 404 page and stop. */
function not_found(): never
{
    http_response_code(404);
    require ROOT . '/404.php';
    exit;
}

// ------------------------------------------------------------ language

/** Translate a key; ":name" placeholders are replaced from $replace. */
function t(string $key, array $replace = []): string
{
    $text = $GLOBALS['translations'][$key] ?? $key;
    foreach ($replace as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }
    return $text;
}

function is_rtl(): bool
{
    return LANG === 'ar';
}

function other_lang(): string
{
    return LANG === 'ar' ? 'en' : 'ar';
}

/** Link that switches language but stays on the current page. */
function lang_switch_url(): string
{
    $query = $_GET;
    $query['lang'] = other_lang();
    return strtok($_SERVER['REQUEST_URI'] ?? url(), '?') . '?' . http_build_query($query);
}

/**
 * Pick the current-language version of a bilingual column
 * (title_ar / title_en ...), falling back to the other language.
 */
function loc(array $row, string $field): string
{
    $primary  = (string) ($row[$field . '_' . LANG] ?? '');
    $fallback = (string) ($row[$field . '_' . other_lang()] ?? '');
    return trim($primary) !== '' ? $primary : $fallback;
}

/** Pick the current-language entry from a ['ar' => .., 'en' => ..] array. */
function pick(array $values): string
{
    return (string) ($values[LANG] ?? reset($values));
}

function site_name(): string
{
    return pick(config('app.name'));
}

// --------------------------------------------------------- flash + old

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type:string, message:string}> */
function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/** Re-fill a form field after a validation error. */
function old(string $key, mixed $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) || is_numeric($value) ? (string) $value : '';
}

// ---------------------------------------------------------- formatting

function format_date(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    $months = [
        'ar' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    ];
    $month = $months[LANG][(int) date('n', $ts) - 1];
    $date  = LANG === 'ar'
        ? date('j', $ts) . ' ' . $month . ' ' . date('Y', $ts)
        : $month . ' ' . date('j, Y', $ts);
    return $withTime ? $date . ' · ' . date('H:i', $ts) : $date;
}

/** URL-friendly slug that keeps Arabic letters. */
function slugify(string $text): string
{
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = mb_strtolower($text);
    $text = preg_replace('~[^\p{L}\p{N}]+~u', '-', $text) ?? '';
    $text = trim($text, '-');
    return mb_substr($text, 0, 120);
}

/** Plain-text summary of an HTML body. */
function excerpt(string $html, int $length = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')) ?? '');
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $lastSpace = mb_strrpos($cut, ' ');
    return rtrim($lastSpace ? mb_substr($cut, 0, $lastSpace) : $cut, ' ،,.') . '…';
}

/** Estimated reading time in minutes (about 200 words a minute). */
function reading_time(string $html): int
{
    $words = preg_split('/\s+/u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return max(1, (int) ceil(count($words) / 200));
}

// ----------------------------------------------------------- pagination

/**
 * @return array{page:int, pages:int, per_page:int, offset:int, total:int}
 */
function paginate(int $total, int $perPage): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    return [
        'page'     => $page,
        'pages'    => $pages,
        'per_page' => $perPage,
        'offset'   => ($page - 1) * $perPage,
        'total'    => $total,
    ];
}

/** URL of the current page with a different ?page= value. */
function page_url(int $page): string
{
    $query = $_GET;
    $query['page'] = $page;
    unset($query['lang']);
    return strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($query);
}

// --------------------------------------------------------------- images

function post_image_url(?string $file): ?string
{
    return $file ? url('uploads/posts/' . rawurlencode($file)) : null;
}

function avatar_url(?string $file): string
{
    return $file ? url('uploads/avatars/' . rawurlencode($file)) : url('assets/img/avatar.svg');
}

// ---------------------------------------------------------------- icons

/** Inline SVG icon (no icon-font download needed). */
function icon(string $name, int $size = 18): string
{
    static $paths = [
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'eye'      => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'comment'  => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>',
        'bookmark' => '<path d="M6 3h12v18l-6-4-6 4V3Z"/>',
        'star'     => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.500 20.2l1-6.200L3 9.600l6.200-.9L12 3Z"/>',
        'moon'     => '<path d="M20 14.500A8 8 0 0 1 9.500 4 8 8 0 1 0 20 14.500Z"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.500 1.500M17.500 17.500 19 19M5 19l1.500-1.500M17.500 6.500 19 5"/>',
        'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.500 3 14.500 0 18M12 3c-3 3.500-3 14.500 0 18"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="m13.500 6.500 4 4"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'check'    => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'x'        => '<path d="M6 6l12 12M18 6 6 18"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone'    => '<path d="M5 4h4l2 5-2.500 1.500a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
        'pin'      => '<path d="M12 21s7-6.200 7-11a7 7 0 0 0-14 0c0 4.800 7 11 7 11Z"/><circle cx="12" cy="10" r="2.500"/>',
        'rss'      => '<path d="M5 11a8 8 0 0 1 8 8M5 5a14 14 0 0 1 14 14"/><circle cx="6" cy="18" r="1.500"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'file'     => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4M9 13h6M9 17h6"/>',
        'folder'   => '<path d="M3 6h6l2 2h10v11H3V6Z"/>',
        'users'    => '<circle cx="9" cy="8" r="3.500"/><path d="M2 20c0-3.500 3-5.500 7-5.500s7 2 7 5.500"/><path d="M16 4.500a3.500 3.500 0 0 1 0 7M18.500 14.800c2 .700 3.500 2.300 3.500 5.200"/>',
        'logout'   => '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
        'share'    => '<circle cx="6" cy="12" r="2.500"/><circle cx="18" cy="6" r="2.500"/><circle cx="18" cy="18" r="2.500"/><path d="m8.200 10.900 7.600-3.800M8.200 13.100l7.600 3.800"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    ];
    $body = $paths[$name] ?? '';
    return '<svg class="icon icon-' . $name . '" width="' . $size . '" height="' . $size
        . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

/** Five stars filled according to an average (0–5). */
function stars(?float $average): string
{
    $pct = max(0, min(100, (float) $average / 5 * 100));
    return '<span class="stars" role="img" aria-label="' . e(t('rating.out_of', ['n' => number_format((float) $average, 1)])) . '">'
        . '<span class="stars-fill" style="width:' . $pct . '%">★★★★★</span>★★★★★</span>';
}

/** Render a view file from app/views with the given variables. */
function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require ROOT . '/app/views/' . $name . '.php';
}
