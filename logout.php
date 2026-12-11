<?php
/** Sign out (POST only, so a link on another site cannot log you out). */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (is_post()) {
    csrf_check();
    logout_user();
}
redirect(url());
