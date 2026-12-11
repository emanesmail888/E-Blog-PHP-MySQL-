<?php
/** Account settings: profile, password, delete account. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require_login();

$me     = user();
$errors = [];

if (is_post()) {
    csrf_check();
    $action = input('action');
    $stored = Database::one('SELECT * FROM users WHERE id = ?', [(int) $me['id']]);

    if ($action === 'profile') {
        $name   = input('name');
        $email  = mb_strtolower(input('email'));
        $bio    = mb_substr(input('bio'), 0, 500);
        $gender = in_array(input('gender'), ['male', 'female'], true) ? input('gender') : null;

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = t('validation.name');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors['email'] = t('validation.email');
        } elseif (Database::value('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, (int) $me['id']])) {
            $errors['email'] = t('validation.email_taken');
        }

        $data = ['name' => $name, 'email' => $email, 'bio' => $bio ?: null, 'gender' => $gender];
        if (!$errors && Uploader::has('avatar')) {
            try {
                $data['avatar'] = Uploader::image('avatar', 'avatar');
            } catch (RuntimeException $ex) {
                $errors['avatar'] = $ex->getMessage();
            }
        }
        if (!$errors) {
            Database::update('users', $data, 'id = ?', [(int) $me['id']]);
            if (isset($data['avatar'])) {
                Uploader::delete($stored['avatar'], 'avatar');
            }
            flash('success', t('account.saved'));
            redirect(url('account.php'));
        }
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');

        if (!password_verify($current, $stored['password_hash'])) {
            $errors['current_password'] = t('account.wrong_password');
        } elseif (strlen($new) < 8) {
            $errors['new_password'] = t('validation.password');
        } elseif ($new !== $confirm) {
            $errors['new_password_confirm'] = t('validation.password_match');
        } else {
            Database::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [(int) $me['id']]);
            login_user((int) $me['id']);      // new session id after a password change
            flash('success', t('account.password_changed'));
            redirect(url('account.php'));
        }
    }

    if ($action === 'delete') {
        if (!password_verify((string) ($_POST['confirm_password'] ?? ''), $stored['password_hash'])) {
            $errors['confirm_password'] = t('account.wrong_password');
        } elseif ($stored['role'] === 'admin'
            && (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1") <= 1) {
            $errors['confirm_password'] = t('account.last_admin');
        } else {
            foreach (Database::all('SELECT image FROM posts WHERE user_id = ?', [(int) $me['id']]) as $row) {
                Uploader::delete($row['image'], 'post');
            }
            Uploader::delete($stored['avatar'], 'avatar');
            Database::run('DELETE FROM users WHERE id = ?', [(int) $me['id']]);   // posts, comments… cascade
            logout_user();
            redirect(url());
        }
    }
}

view('header', ['pageTitle' => t('nav.account')]);
?>
<div class="container page-head author-head">
    <img class="avatar avatar-xl" src="<?= e(avatar_url($me['avatar'])) ?>" alt="" width="96" height="96">
    <div>
        <p class="eyebrow"><?= e(t('nav.account')) ?></p>
        <h1><?= e($me['name']) ?></h1>
        <p class="muted" dir="ltr"><?= e($me['email']) ?></p>
    </div>
</div>

<div class="container account-grid">
    <form class="card" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">
        <h2><?= e(t('account.profile')) ?></h2>
        <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
            <label for="name"><?= e(t('form.name')) ?></label>
            <input id="name" type="text" name="name" required maxlength="100" value="<?= e(old('name', $me['name'])) ?>">
<?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
            <label for="email"><?= e(t('form.email')) ?></label>
            <input id="email" type="email" name="email" required dir="ltr" value="<?= e(old('email', $me['email'])) ?>">
<?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="bio"><?= e(t('form.bio')) ?></label>
            <textarea id="bio" name="bio" rows="3" maxlength="500"><?= e(old('bio', $me['bio'] ?? '')) ?></textarea>
        </div>
        <fieldset class="field">
            <legend><?= e(t('form.gender')) ?></legend>
<?php $g = old('gender', $me['gender'] ?? ''); ?>
            <label class="radio"><input type="radio" name="gender" value="female" <?= $g === 'female' ? 'checked' : '' ?>> <?= e(t('form.female')) ?></label>
            <label class="radio"><input type="radio" name="gender" value="male" <?= $g === 'male' ? 'checked' : '' ?>> <?= e(t('form.male')) ?></label>
        </fieldset>
        <div class="field <?= isset($errors['avatar']) ? 'has-error' : '' ?>">
            <label for="avatar"><?= e(t('form.avatar')) ?></label>
            <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
<?php if (isset($errors['avatar'])): ?><p class="field-error"><?= e($errors['avatar']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit"><?= e(t('action.save')) ?></button>
    </form>

    <div class="stack">
        <form class="card" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <h2><?= e(t('account.password')) ?></h2>
            <div class="field <?= isset($errors['current_password']) ? 'has-error' : '' ?>">
                <label for="current_password"><?= e(t('account.current_password')) ?></label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password" dir="ltr">
<?php if (isset($errors['current_password'])): ?><p class="field-error"><?= e($errors['current_password']) ?></p><?php endif; ?>
            </div>
            <div class="field <?= isset($errors['new_password']) ? 'has-error' : '' ?>">
                <label for="new_password"><?= e(t('account.new_password')) ?></label>
                <input id="new_password" type="password" name="new_password" required minlength="8" autocomplete="new-password" dir="ltr">
<?php if (isset($errors['new_password'])): ?><p class="field-error"><?= e($errors['new_password']) ?></p><?php endif; ?>
            </div>
            <div class="field <?= isset($errors['new_password_confirm']) ? 'has-error' : '' ?>">
                <label for="new_password_confirm"><?= e(t('form.password_confirm')) ?></label>
                <input id="new_password_confirm" type="password" name="new_password_confirm" required autocomplete="new-password" dir="ltr">
<?php if (isset($errors['new_password_confirm'])): ?><p class="field-error"><?= e($errors['new_password_confirm']) ?></p><?php endif; ?>
            </div>
            <button class="btn btn-primary" type="submit"><?= e(t('account.change_password')) ?></button>
        </form>

        <form class="card card-danger" method="post" data-confirm="<?= e(t('account.delete_confirm')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <h2><?= e(t('account.delete')) ?></h2>
            <p class="muted"><?= e(t('account.delete_text')) ?></p>
            <div class="field <?= isset($errors['confirm_password']) ? 'has-error' : '' ?>">
                <label for="confirm_password"><?= e(t('account.current_password')) ?></label>
                <input id="confirm_password" type="password" name="confirm_password" required autocomplete="current-password" dir="ltr">
<?php if (isset($errors['confirm_password'])): ?><p class="field-error"><?= e($errors['confirm_password']) ?></p><?php endif; ?>
            </div>
            <button class="btn btn-danger" type="submit"><?= e(t('account.delete')) ?></button>
        </form>
    </div>
</div>
<?php view('footer'); ?>
