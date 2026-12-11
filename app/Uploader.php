<?php

declare(strict_types=1);

/**
 * Safe image uploads.
 *
 * Every upload is verified by its real content (not its extension), then
 * re-encoded with GD: resized, converted to WebP and saved under a random
 * name. Re-encoding also strips metadata and anything hidden in the file.
 */
final class Uploader
{
    private const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /** True when the form field contains a file. */
    public static function has(string $field): bool
    {
        return isset($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /**
     * Store an uploaded image and return its new file name.
     *
     * @param 'post'|'avatar' $kind
     * @throws RuntimeException with a translated message when the file is rejected
     */
    public static function image(string $field, string $kind): string
    {
        $file = $_FILES[$field] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException(t('upload.failed'));
        }
        if ($file['size'] > (int) config('uploads.max_bytes')) {
            throw new RuntimeException(t('upload.too_large', [
                'mb' => (int) (config('uploads.max_bytes') / 1048576),
            ]));
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, self::MIME_TYPES, true) || @getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException(t('upload.bad_type'));
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png'  => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
            'image/gif'  => @imagecreatefromgif($file['tmp_name']),
        };
        if (!$source) {
            throw new RuntimeException(t('upload.bad_type'));
        }

        $image = $kind === 'avatar'
            ? self::cropSquare($source, (int) config('uploads.avatar_size'))
            : self::fitWidth($source, (int) config('uploads.post_width'));

        $dir = ROOT . '/uploads/' . ($kind === 'avatar' ? 'avatars' : 'posts');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $name    = bin2hex(random_bytes(12));
        $quality = (int) config('uploads.webp_quality');
        if (function_exists('imagewebp')) {
            $name .= '.webp';
            $saved = imagewebp($image, $dir . '/' . $name, $quality);
        } else {
            $name .= '.jpg';
            $saved = imagejpeg($image, $dir . '/' . $name, $quality);
        }
        imagedestroy($image);

        if (!$saved) {
            throw new RuntimeException(t('upload.failed'));
        }
        return $name;
    }

    /** Remove a previously stored file (ignores names that look unsafe). */
    public static function delete(?string $name, string $kind): void
    {
        if (!$name || !preg_match('/^[a-z0-9_-]+\.(webp|jpg)$/i', $name)) {
            return;
        }
        // Demo images that ship with the project are shared, so keep them.
        if (str_starts_with($name, 'demo-')) {
            return;
        }
        $path = ROOT . '/uploads/' . ($kind === 'avatar' ? 'avatars' : 'posts') . '/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private static function fitWidth(GdImage $src, int $maxWidth): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= $maxWidth) {
            return self::flatten($src, $w, $h, 0, 0, $w, $h);
        }
        $newH = (int) round($h * $maxWidth / $w);
        return self::flatten($src, $maxWidth, $newH, 0, 0, $w, $h);
    }

    private static function cropSquare(GdImage $src, int $size): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        return self::flatten($src, $size, $size, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $side, $side);
    }

    /** Resample onto a white canvas (transparent PNGs get a clean background). */
    private static function flatten(GdImage $src, int $dstW, int $dstH, int $sx, int $sy, int $sw, int $sh): GdImage
    {
        $dst = imagecreatetruecolor($dstW, $dstH);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $dstW, $dstH, $sw, $sh);
        imagedestroy($src);
        return $dst;
    }
}
