<?php
/** Newsletter sign-up (form in the footer and sidebar). */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (is_post()) {
    csrf_check();
    $email = mb_strtolower(input('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        flash('error', t('validation.email'));
    } else {
        Database::run('INSERT IGNORE INTO subscribers (email) VALUES (?)', [$email]);
        flash('success', t('newsletter.thanks'));
    }
}
redirect(safe_redirect_target(parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH) ?: null));
