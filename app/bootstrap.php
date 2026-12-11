<?php
/**
 * Loaded at the top of every page: configuration, session, database,
 * language and helper functions.
 */

declare(strict_types=1);

define('ROOT', dirname(__DIR__));

$config = require ROOT . '/config/config.php';

date_default_timezone_set($config['app']['timezone']);
mb_internal_encoding('UTF-8');

// ---- Error handling ---------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', $config['app']['debug'] ? '1' : '0');
ini_set('log_errors', '1');

require __DIR__ . '/Database.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/security.php';
require __DIR__ . '/Uploader.php';
require __DIR__ . '/posts.php';

set_exception_handler(static function (Throwable $e) use ($config): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    $detail = $config['app']['debug'] ? e($e->getMessage()) : '';
    $isDb   = $e instanceof PDOException;
    echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
        . '<div style="font-family:system-ui;max-width:560px;margin:15vh auto;padding:24px;text-align:center">'
        . '<h1 style="font-size:22px">' . ($isDb ? 'Database connection problem' : 'Something went wrong') . '</h1>'
        . '<p style="color:#555">' . ($isDb
            ? 'Import <code>database/blog.sql</code> and check the settings in <code>config/config.php</code>.'
            : 'Please try again in a moment.') . '</p>'
        . ($detail ? '<pre style="text-align:left;white-space:pre-wrap;background:#f4f4f4;padding:12px;border-radius:8px">' . $detail . '</pre>' : '')
        . '</div>';
});

// ---- Base URL (works in a sub-folder such as /blog) -------------------
if ($config['app']['base_url'] !== '') {
    define('BASE_URL', rtrim($config['app']['base_url'], '/'));
} else {
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = str_replace('\\', '/', (string) realpath(ROOT));
    $base    = ($docRoot !== '' && str_starts_with($appRoot, $docRoot))
        ? substr($appRoot, strlen($docRoot))
        : '';
    define('BASE_URL', rtrim($base, '/'));
}

// ---- Session ----------------------------------------------------------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('eblog_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

// ---- Security headers -------------------------------------------------
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ---- Database ---------------------------------------------------------
Database::connect($config['db']);

// ---- Language ---------------------------------------------------------
$languages = $config['app']['languages'];
if (isset($_GET['lang']) && in_array($_GET['lang'], $languages, true)) {
    $_SESSION['lang'] = $_GET['lang'];
    setcookie('lang', $_GET['lang'], [
        'expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax',
    ]);
    // Reload the same page without ?lang= so the URL stays clean.
    $query = $_GET;
    unset($query['lang']);
    $path = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $path . ($query ? '?' . http_build_query($query) : ''));
    exit;
}
$lang = $_SESSION['lang'] ?? ($_COOKIE['lang'] ?? $config['app']['default_lang']);
if (!in_array($lang, $languages, true)) {
    $lang = $config['app']['default_lang'];
}
define('LANG', $lang);
$GLOBALS['translations'] = require __DIR__ . '/lang/' . LANG . '.php';
$GLOBALS['config']       = $config;

// ---- Signed-in user (re-read each request so bans apply immediately) --
$GLOBALS['user'] = null;
if (!empty($_SESSION['user_id'])) {
    $GLOBALS['user'] = Database::one(
        'SELECT id, name, email, role, avatar, bio, gender, created_at
           FROM users WHERE id = ? AND is_active = 1',
        [(int) $_SESSION['user_id']]
    );
    if ($GLOBALS['user'] === null) {
        unset($_SESSION['user_id']);
    }
}
