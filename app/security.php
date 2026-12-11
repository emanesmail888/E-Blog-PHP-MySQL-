<?php
/**
 * Authentication, CSRF protection, login throttling and HTML cleaning.
 */

declare(strict_types=1);

// ------------------------------------------------------------------ auth

/** The signed-in user row, or null for guests. */
function user(): ?array
{
    return $GLOBALS['user'];
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function login_user(int $userId): void
{
    session_regenerate_id(true);          // prevents session fixation
    $_SESSION['user_id'] = $userId;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Guests are sent to the login page and brought back afterwards. */
function require_login(): void
{
    if (user() === null) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? url();
        flash('info', t('auth.login_required'));
        redirect(url('login.php'));
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        flash('error', t('auth.admin_only'));
        redirect(url());
    }
}

/** Only allow redirects back into this site (never to another domain). */
function safe_redirect_target(?string $target): string
{
    if (is_string($target) && str_starts_with($target, '/') && !str_starts_with($target, '//')) {
        return $target;
    }
    return url();
}

// ------------------------------------------------------------------ CSRF

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_check(): void
{
    $sent = $_POST['_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        flash('error', t('error.csrf'));
        redirect($_SERVER['HTTP_REFERER'] ?? url());
    }
}

// -------------------------------------------------------- login throttle

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function too_many_login_attempts(string $email): bool
{
    $minutes = (int) config('security.lockout_minutes');
    $count = (int) Database::value(
        'SELECT COUNT(*) FROM login_attempts
          WHERE (ip = ? OR email = ?) AND created_at > (NOW() - INTERVAL ? MINUTE)',
        [client_ip(), $email, $minutes]
    );
    return $count >= (int) config('security.max_login_attempts');
}

function record_login_attempt(string $email): void
{
    Database::insert('login_attempts', ['ip' => client_ip(), 'email' => mb_substr($email, 0, 190)]);
    // Housekeeping: forget attempts older than a day.
    Database::run('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
}

function clear_login_attempts(string $email): void
{
    Database::run('DELETE FROM login_attempts WHERE ip = ? OR email = ?', [client_ip(), $email]);
}

// ---------------------------------------------------------- HTML cleaning

/**
 * Keep only a small whitelist of formatting tags in article bodies.
 * Scripts, inline styles, event handlers and unsafe links are removed,
 * so stored content can be printed without an XSS risk.
 */
function clean_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    // Plain text (no tags at all): turn blank-line-separated blocks into paragraphs.
    if ($html === strip_tags($html)) {
        $blocks = preg_split('/\R{2,}/u', $html) ?: [];
        return implode("\n", array_map(
            static fn ($b) => '<p>' . nl2br(e(trim($b)), false) . '</p>',
            array_filter($blocks, static fn ($b) => trim($b) !== '')
        ));
    }

    $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h2', 'h3', 'h4',
                'ul', 'ol', 'li', 'blockquote', 'a', 'code', 'pre', 'hr'];
    $dropWithContent = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
                        'button', 'select', 'textarea', 'svg', 'math', 'link', 'meta',
                        'noscript', 'template', 'title', 'head'];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="utf-8"?><html><body><div id="clean-root">' . $html . '</div></body></html>',
        LIBXML_NONET
    );
    libxml_clear_errors();

    $root = $doc->getElementById('clean-root');
    if ($root === null) {
        return e(strip_tags($html));
    }

    $walk = static function (DOMNode $node) use (&$walk, $allowed, $dropWithContent, $doc): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, $dropWithContent, true)) {
                $node->removeChild($child);
                continue;
            }

            $walk($child);

            // Browsers' editors emit <div> for new lines: treat it as a paragraph.
            if ($tag === 'div' || $tag === 'h1') {
                $replacement = $doc->createElement($tag === 'div' ? 'p' : 'h2');
                while ($child->firstChild) {
                    $replacement->appendChild($child->firstChild);
                }
                $node->replaceChild($replacement, $child);
                continue;
            }

            if (!in_array($tag, $allowed, true)) {
                // Unknown tag: keep its text/children, drop the tag itself.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $href = $tag === 'a' ? trim($child->getAttribute('href')) : '';
            foreach (iterator_to_array($child->attributes) as $attr) {
                $child->removeAttribute($attr->nodeName);
            }
            if ($tag === 'a') {
                if (preg_match('~^(https?://|mailto:|/|#)~i', $href)) {
                    $child->setAttribute('href', $href);
                    $child->setAttribute('rel', 'noopener nofollow');
                } else {
                    $child->setAttribute('href', '#');
                }
            }
        }
    };
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return trim($out);
}
