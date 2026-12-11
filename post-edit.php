<?php
/** Write a new post or edit an existing one (authors: their own; admins: any). */

declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require_login();

$me   = user();
$id   = (int) query('id');
$post = $id ? post_by_id($id) : null;

if ($id && !$post) {
    not_found();
}
if ($post && !is_admin() && (int) $post['user_id'] !== (int) $me['id']) {
    http_response_code(403);
    flash('error', t('error.forbidden'));
    redirect(url('my-posts.php'));
}

$cats   = categories(false);
$errors = [];

// Values shown in the form: the saved post, or what was just submitted.
$form = [
    'title_ar'    => $post['title_ar'] ?? '',
    'title_en'    => $post['title_en'] ?? '',
    'excerpt_ar'  => $post['excerpt_ar'] ?? '',
    'excerpt_en'  => $post['excerpt_en'] ?? '',
    'body_ar'     => $post['body_ar'] ?? '',
    'body_en'     => $post['body_en'] ?? '',
    'category_id' => (int) ($post['category_id'] ?? 0),
    'status'      => $post['status'] ?? 'published',
    'is_featured' => (int) ($post['is_featured'] ?? 0),
    'tags'        => $post ? implode(', ', array_column(post_tags((int) $post['id']), 'name')) : '',
];

if (is_post()) {
    csrf_check();

    $form['title_ar']    = mb_substr(input('title_ar'), 0, 200);
    $form['title_en']    = mb_substr(input('title_en'), 0, 200);
    $form['excerpt_ar']  = mb_substr(input('excerpt_ar'), 0, 400);
    $form['excerpt_en']  = mb_substr(input('excerpt_en'), 0, 400);
    $form['body_ar']     = clean_html((string) ($_POST['body_ar'] ?? ''));
    $form['body_en']     = clean_html((string) ($_POST['body_en'] ?? ''));
    $form['category_id'] = (int) input('category_id');
    $form['status']      = input('status') === 'draft' ? 'draft' : 'published';
    $form['tags']        = input('tags');
    if (is_admin()) {
        $form['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
    }

    $hasAr = $form['title_ar'] !== '' && trim(strip_tags($form['body_ar'])) !== '';
    $hasEn = $form['title_en'] !== '' && trim(strip_tags($form['body_en'])) !== '';
    if (!$hasAr && !$hasEn) {
        $errors['content'] = t('editor.need_one_language');
    }
    // A half-filled language (title without text or the reverse) is almost always a mistake.
    foreach (['ar', 'en'] as $l) {
        $titleSet = $form['title_' . $l] !== '';
        $bodySet  = trim(strip_tags($form['body_' . $l])) !== '';
        if ($titleSet !== $bodySet) {
            $errors['content_' . $l] = t('editor.incomplete_language');
        }
    }
    if (!in_array($form['category_id'], array_map('intval', array_column($cats, 'id')), true)) {
        $errors['category_id'] = t('validation.category');
    }

    $newImage = null;
    if (!$errors && Uploader::has('image')) {
        try {
            $newImage = Uploader::image('image', 'post');
        } catch (RuntimeException $ex) {
            $errors['image'] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $data = [
            'category_id' => $form['category_id'],
            'title_ar'    => $form['title_ar'],
            'title_en'    => $form['title_en'],
            'excerpt_ar'  => $form['excerpt_ar'],
            'excerpt_en'  => $form['excerpt_en'],
            'body_ar'     => $form['body_ar'],
            'body_en'     => $form['body_en'],
            'status'      => $form['status'],
            'is_featured' => $form['is_featured'],
        ];

        if ($newImage) {
            $data['image'] = $newImage;
        } elseif ($post && isset($_POST['remove_image'])) {
            $data['image'] = null;
        }
        // Stamp the publication date the first time a post goes live.
        if ($form['status'] === 'published' && empty($post['published_at'])) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }

        if ($post) {
            Database::update('posts', $data, 'id = ?', [(int) $post['id']]);
            if (array_key_exists('image', $data) && $post['image'] !== $data['image']) {
                Uploader::delete($post['image'], 'post');
            }
            $postId = (int) $post['id'];
            $slug   = $post['slug'];          // URLs stay stable after editing
            flash('success', t('editor.updated'));
        } else {
            $slug = unique_slug('posts', slugify($form['title_en'] ?: $form['title_ar']));
            $postId = Database::insert('posts', $data + ['user_id' => (int) $me['id'], 'slug' => $slug]);
            flash('success', t('editor.created'));
        }

        sync_post_tags($postId, $form['tags']);
        redirect(url('post.php', ['slug' => $slug]));
    }
}

view('header', ['pageTitle' => $post ? t('editor.edit_title') : t('editor.new_title')]);
?>
<div class="container page-head">
    <p class="eyebrow"><?= e(t('nav.my_posts')) ?></p>
    <h1><?= e($post ? t('editor.edit_title') : t('editor.new_title')) ?></h1>
    <p class="muted"><?= e(t('editor.intro')) ?></p>
</div>

<div class="container">
    <form class="editor-form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
<?php if (isset($errors['content'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['content']) ?></div>
<?php endif; ?>

        <div class="editor-main">
<?php foreach (['ar' => 'العربية', 'en' => 'English'] as $l => $label): ?>
            <fieldset class="card lang-panel" lang="<?= $l ?>" dir="<?= $l === 'ar' ? 'rtl' : 'ltr' ?>">
                <legend><span class="badge"><?= strtoupper($l) ?></span> <?= e($label) ?></legend>
<?php if (isset($errors['content_' . $l])): ?>
                <p class="field-error"><?= e($errors['content_' . $l]) ?></p>
<?php endif; ?>
                <div class="field">
                    <label for="title_<?= $l ?>"><?= e(t('editor.title')) ?></label>
                    <input id="title_<?= $l ?>" type="text" name="title_<?= $l ?>" maxlength="200" value="<?= e($form['title_' . $l]) ?>">
                </div>
                <div class="field">
                    <label for="excerpt_<?= $l ?>"><?= e(t('editor.excerpt')) ?> <small class="muted">(<?= e(t('form.optional')) ?>)</small></label>
                    <textarea id="excerpt_<?= $l ?>" name="excerpt_<?= $l ?>" rows="2" maxlength="400"><?= e($form['excerpt_' . $l]) ?></textarea>
                </div>
                <div class="field">
                    <label for="body_<?= $l ?>"><?= e(t('editor.body')) ?></label>
                    <textarea id="body_<?= $l ?>" name="body_<?= $l ?>" rows="12" data-editor
                              data-labels="<?= e(json_encode([
                                  'bold' => t('editor.tb_bold'), 'italic' => t('editor.tb_italic'),
                                  'h2' => t('editor.tb_heading'), 'h3' => t('editor.tb_subheading'),
                                  'ul' => t('editor.tb_list'), 'ol' => t('editor.tb_numbered'),
                                  'quote' => t('editor.tb_quote'), 'link' => t('editor.tb_link'),
                                  'clear' => t('editor.tb_clear'), 'linkPrompt' => t('editor.link_prompt'),
                              ], JSON_UNESCAPED_UNICODE)) ?>"><?= e($form['body_' . $l]) ?></textarea>
                </div>
            </fieldset>
<?php endforeach; ?>
        </div>

        <div class="editor-side">
            <div class="card">
                <div class="field <?= isset($errors['category_id']) ? 'has-error' : '' ?>">
                    <label for="category_id"><?= e(t('editor.category')) ?></label>
                    <select id="category_id" name="category_id" required>
                        <option value=""><?= e(t('editor.choose')) ?></option>
<?php foreach ($cats as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $form['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e(loc($cat, 'name')) ?></option>
<?php endforeach; ?>
                    </select>
<?php if (isset($errors['category_id'])): ?><p class="field-error"><?= e($errors['category_id']) ?></p><?php endif; ?>
                </div>
                <div class="field">
                    <label for="tags"><?= e(t('editor.tags')) ?></label>
                    <input id="tags" type="text" name="tags" value="<?= e($form['tags']) ?>" maxlength="300">
                    <p class="field-hint"><?= e(t('editor.tags_hint')) ?></p>
                </div>
                <div class="field">
                    <label for="status"><?= e(t('editor.status')) ?></label>
                    <select id="status" name="status">
                        <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>><?= e(t('status.published')) ?></option>
                        <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>><?= e(t('status.draft')) ?></option>
                    </select>
                </div>
<?php if (is_admin()): ?>
                <label class="checkbox"><input type="checkbox" name="is_featured" value="1" <?= $form['is_featured'] ? 'checked' : '' ?>> <?= e(t('editor.featured')) ?></label>
<?php endif; ?>
            </div>

            <div class="card">
                <div class="field <?= isset($errors['image']) ? 'has-error' : '' ?>">
                    <label for="image"><?= e(t('editor.image')) ?></label>
<?php if (!empty($post['image'])): ?>
                    <img class="image-preview" src="<?= e(post_image_url($post['image'])) ?>" alt="" data-preview-for="image">
                    <label class="checkbox"><input type="checkbox" name="remove_image" value="1"> <?= e(t('editor.remove_image')) ?></label>
<?php else: ?>
                    <img class="image-preview" alt="" hidden data-preview-for="image">
<?php endif; ?>
                    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                    <p class="field-hint"><?= e(t('editor.image_hint', ['mb' => (int) (config('uploads.max_bytes') / 1048576)])) ?></p>
<?php if (isset($errors['image'])): ?><p class="field-error"><?= e($errors['image']) ?></p><?php endif; ?>
                </div>
            </div>

            <button class="btn btn-primary btn-block" type="submit"><?= e($post ? t('editor.save') : t('editor.publish')) ?></button>
            <a class="btn btn-ghost btn-block" href="<?= e(url('my-posts.php')) ?>"><?= e(t('action.cancel')) ?></a>
        </div>
    </form>
</div>
<?php view('footer'); ?>
