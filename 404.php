<?php
/** Not-found page (also used by not_found()). */

declare(strict_types=1);
if (!defined('ROOT')) {
    require __DIR__ . '/app/bootstrap.php';
    http_response_code(404);
}

view('header', ['pageTitle' => t('error.404_title')]);
?>
<div class="container error-page">
    <p class="error-code">404</p>
    <h1><?= e(t('error.404_title')) ?></h1>
    <p class="muted"><?= e(t('error.404_text')) ?></p>
    <a class="btn btn-primary" href="<?= e(url()) ?>"><?= e(t('nav.back_home')) ?></a>
</div>
<?php view('footer'); ?>
