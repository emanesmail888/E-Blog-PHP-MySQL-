<?php
/** Contact form: stores the message for the admin panel and e-mails a copy. */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

$errors = [];
if (is_post()) {
    csrf_check();
    $name    = input('name');
    $email   = input('email');
    $subject = input('subject');
    $message = input('message');

    // Honeypot: real visitors never fill this hidden field, bots usually do.
    if (input('website') !== '') {
        redirect(url('contact.php'));
    }

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = t('validation.name');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = t('validation.email');
    }
    if (mb_strlen($subject) < 3 || mb_strlen($subject) > 200) {
        $errors['subject'] = t('validation.subject');
    }
    if (mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
        $errors['message'] = t('validation.message');
    }

    if (!$errors) {
        Database::insert('messages', compact('name', 'email', 'subject', 'message'));

        // Best-effort e-mail copy. Line breaks are stripped from header values
        // so the form cannot be used to inject extra mail headers.
        $clean = static fn (string $v): string => str_replace(["\r", "\n"], ' ', $v);
        @mail(
            (string) config('contact.email'),
            '=?UTF-8?B?' . base64_encode($clean($subject)) . '?=',
            "From: {$clean($name)} <{$clean($email)}>\n\n" . $message,
            "Content-Type: text/plain; charset=UTF-8\r\nReply-To: " . $clean($email)
        );

        flash('success', t('contact.sent'));
        redirect(url('contact.php'));
    }
}

$me = user();
view('header', ['pageTitle' => t('nav.contact'), 'activeNav' => 'contact']);
?>
<div class="container page-head">
    <p class="eyebrow"><?= e(t('nav.contact')) ?></p>
    <h1><?= e(t('contact.title')) ?></h1>
    <p class="muted"><?= e(t('contact.text')) ?></p>
</div>

<div class="container contact-grid">
    <form class="card" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="hp" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div class="field-row">
            <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
                <label for="name"><?= e(t('form.name')) ?></label>
                <input id="name" type="text" name="name" required maxlength="100" value="<?= e(old('name', $me['name'] ?? '')) ?>">
<?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
                <label for="email"><?= e(t('form.email')) ?></label>
                <input id="email" type="email" name="email" required dir="ltr" value="<?= e(old('email', $me['email'] ?? '')) ?>">
<?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="field <?= isset($errors['subject']) ? 'has-error' : '' ?>">
            <label for="subject"><?= e(t('form.subject')) ?></label>
            <input id="subject" type="text" name="subject" required maxlength="200" value="<?= e(old('subject')) ?>">
<?php if (isset($errors['subject'])): ?><p class="field-error"><?= e($errors['subject']) ?></p><?php endif; ?>
        </div>
        <div class="field <?= isset($errors['message']) ? 'has-error' : '' ?>">
            <label for="message"><?= e(t('form.message')) ?></label>
            <textarea id="message" name="message" rows="7" required maxlength="5000"><?= e(old('message')) ?></textarea>
<?php if (isset($errors['message'])): ?><p class="field-error"><?= e($errors['message']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit"><?= icon('mail') ?> <?= e(t('contact.send')) ?></button>
    </form>

    <aside class="card contact-info">
        <h2><?= e(t('footer.contact')) ?></h2>
        <ul>
            <li><?= icon('pin') ?> <span><?= e(pick(config('contact.address'))) ?></span></li>
            <li><?= icon('phone') ?> <span dir="ltr"><?= e(config('contact.phone')) ?></span></li>
            <li><?= icon('mail') ?> <a href="mailto:<?= e(config('contact.email')) ?>"><?= e(config('contact.email')) ?></a></li>
        </ul>
        <p class="muted"><?= e(t('contact.reply_time')) ?></p>
    </aside>
</div>
<?php view('footer'); ?>
