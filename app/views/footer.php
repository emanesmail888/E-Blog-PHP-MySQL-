</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand" href="<?= e(url()) ?>">
                <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="36" height="36">
                <span><?= e(site_name()) ?></span>
            </a>
            <p class="footer-about"><?= e(t('footer.about')) ?></p>
        </div>

        <div>
            <h2><?= e(t('sidebar.categories')) ?></h2>
            <ul>
<?php foreach (array_slice(categories(), 0, 6) as $cat): ?>
                <li><a href="<?= e(url('category.php', ['slug' => $cat['slug']])) ?>"><?= e(loc($cat, 'name')) ?></a></li>
<?php endforeach; ?>
            </ul>
        </div>

        <div>
            <h2><?= e(t('footer.contact')) ?></h2>
            <ul class="footer-contact">
                <li><?= icon('pin', 16) ?> <?= e(pick(config('contact.address'))) ?></li>
                <li><?= icon('phone', 16) ?> <span dir="ltr"><?= e(config('contact.phone')) ?></span></li>
                <li><?= icon('mail', 16) ?> <a href="mailto:<?= e(config('contact.email')) ?>"><?= e(config('contact.email')) ?></a></li>
                <li><?= icon('rss', 16) ?> <a href="<?= e(url('feed.php')) ?>"><?= e(t('footer.rss')) ?></a></li>
            </ul>
        </div>

        <div>
            <h2><?= e(t('newsletter.title')) ?></h2>
            <p><?= e(t('newsletter.text')) ?></p>
            <form class="inline-form" action="<?= e(url('subscribe.php')) ?>" method="post">
                <?= csrf_field() ?>
                <label class="sr-only" for="footer-email"><?= e(t('form.email')) ?></label>
                <input id="footer-email" type="email" name="email" required maxlength="190" placeholder="name@example.com" dir="ltr">
                <button class="btn btn-primary" type="submit"><?= e(t('newsletter.button')) ?></button>
            </form>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>© <?= date('Y') ?> <?= e(site_name()) ?>. <?= e(t('footer.rights')) ?></p>
        <a href="#main"><?= e(t('footer.top')) ?> ↑</a>
    </div>
</footer>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
