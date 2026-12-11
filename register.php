<?php
/** Create an account. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (user()) {
    redirect(url());
}

$errors = [];
if (is_post()) {
    csrf_check();
    $name     = input('name');
    $email    = mb_strtolower(input('email'));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');
    $gender   = in_array(input('gender'), ['male', 'female'], true) ? input('gender') : null;

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = t('validation.name');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = t('validation.email');
    } elseif (Database::value('SELECT 1 FROM users WHERE email = ?', [$email])) {
        $errors['email'] = t('validation.email_taken');
    }
    if (strlen($password) < 8) {
        $errors['password'] = t('validation.password');
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = t('validation.password_match');
    }

    $avatar = null;
    if (!$errors && Uploader::has('avatar')) {
        try {
            $avatar = Uploader::image('avatar', 'avatar');
        } catch (RuntimeException $ex) {
            $errors['avatar'] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $id = Database::insert('users', [
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'gender'        => $gender,
            'avatar'        => $avatar,
        ]);
        $target = safe_redirect_target($_SESSION['intended'] ?? null);
        login_user($id);
        unset($_SESSION['intended']);
        flash('success', t('auth.registered'));
        redirect($target);
    }
}

view('header', ['pageTitle' => t('nav.register')]);
?>
<div class="container auth-wrap">
    <form class="card auth-card" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <h1><?= e(t('auth.register_title')) ?></h1>
        <p class="muted"><?= e(t('auth.register_text')) ?></p>

        <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
            <label for="name"><?= e(t('form.name')) ?></label>
            <input id="name" type="text" name="name" value="<?= e(old('name')) ?>" required maxlength="100" autocomplete="name">
<?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
            <label for="email"><?= e(t('form.email')) ?></label>
            <input id="email" type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" dir="ltr">
<?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="field-row">
            <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
                <label for="password"><?= e(t('form.password')) ?></label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" dir="ltr">
                <p class="field-hint"><?= e(t('validation.password')) ?></p>
<?php if (isset($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
            </div>
            <div class="field <?= isset($errors['password_confirm']) ? 'has-error' : '' ?>">
                <label for="password_confirm"><?= e(t('form.password_confirm')) ?></label>
                <input id="password_confirm" type="password" name="password_confirm" required autocomplete="new-password" dir="ltr">
<?php if (isset($errors['password_confirm'])): ?><p class="field-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
            </div>
        </div>
        <fieldset class="field">
            <legend><?= e(t('form.gender')) ?> <small class="muted">(<?= e(t('form.optional')) ?>)</small></legend>
            <label class="radio"><input type="radio" name="gender" value="female" <?= old('gender') === 'female' ? 'checked' : '' ?>> <?= e(t('form.female')) ?></label>
            <label class="radio"><input type="radio" name="gender" value="male" <?= old('gender') === 'male' ? 'checked' : '' ?>> <?= e(t('form.male')) ?></label>
        </fieldset>
        <div class="field <?= isset($errors['avatar']) ? 'has-error' : '' ?>">
            <label for="avatar"><?= e(t('form.avatar')) ?> <small class="muted">(<?= e(t('form.optional')) ?>)</small></label>
            <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
<?php if (isset($errors['avatar'])): ?><p class="field-error"><?= e($errors['avatar']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary btn-block" type="submit"><?= e(t('auth.create_account')) ?></button>
        <p class="auth-switch"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('login.php')) ?>"><?= e(t('nav.login')) ?></a></p>
    </form>
</div>
<?php view('footer'); ?>
