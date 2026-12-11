<?php
/** Sign in. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (user()) {
    redirect(url());
}
if (query('next') !== '') {
    $_SESSION['intended'] = query('next');
}

$error = '';
if (is_post()) {
    csrf_check();
    $email    = mb_strtolower(input('email'));
    $password = (string) ($_POST['password'] ?? '');

    if (too_many_login_attempts($email)) {
        $error = t('auth.locked', ['n' => (int) config('security.lockout_minutes')]);
    } else {
        $account = Database::one('SELECT id, password_hash, is_active FROM users WHERE email = ?', [$email]);

        if ($account && password_verify($password, $account['password_hash'])) {
            if (!(int) $account['is_active']) {
                $error = t('auth.disabled');
            } else {
                clear_login_attempts($email);
                // Upgrade the hash automatically if PHP's default algorithm changes.
                if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
                    Database::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [(int) $account['id']]);
                }
                $target = safe_redirect_target($_SESSION['intended'] ?? null);
                login_user((int) $account['id']);
                unset($_SESSION['intended']);
                flash('success', t('auth.welcome_back'));
                redirect($target);
            }
        } else {
            record_login_attempt($email);
            $error = t('auth.invalid');   // same message for unknown e-mail and wrong password
        }
    }
}

view('header', ['pageTitle' => t('nav.login')]);
?>
<div class="container auth-wrap">
    <form class="card auth-card" method="post" novalidate>
        <?= csrf_field() ?>
        <h1><?= e(t('auth.login_title')) ?></h1>
        <p class="muted"><?= e(t('auth.login_text')) ?></p>
<?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>
        <div class="field">
            <label for="email"><?= e(t('form.email')) ?></label>
            <input id="email" type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" dir="ltr" autofocus>
        </div>
        <div class="field">
            <label for="password"><?= e(t('form.password')) ?></label>
            <input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr">
        </div>
        <button class="btn btn-primary btn-block" type="submit"><?= e(t('nav.login')) ?></button>
        <p class="auth-switch"><?= e(t('auth.no_account')) ?> <a href="<?= e(url('register.php')) ?>"><?= e(t('nav.register')) ?></a></p>
    </form>
</div>
<?php view('footer'); ?>
