<?php

declare(strict_types=1);

/**
 * m4p_advancedpopup
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Campaign files: the image (public, in every format of PS_IMAGE_FORMAT) and the file sent by e-mail
 * (private, under var/modules, never linked from the shop).
 */
class M4pPopupMedia
{
    public const IMAGE_DIR = 'm4p_advancedpopup/';
    public const IMAGE_WIDTH = 960;
    public const IMAGE_MAX_BYTES = 8388608;
    public const FILE_MAX_BYTES = 20971520;

    /** @return string[] */
    public static function imageFormats(): array
    {
        $formats = array_filter(array_map('trim', explode(',', (string) Configuration::get('PS_IMAGE_FORMAT'))));
        $formats = array_values(array_intersect($formats, ['jpg', 'png', 'webp', 'avif']));

        return $formats ?: ['jpg'];
    }

    /**
     * Stores an image in every shop format; returns its base name, '' when the content is not a JPG, PNG or WEBP image.
     */
    public static function storeImage(string $path): string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $size = @getimagesize($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !$size || filesize($path) > self::IMAGE_MAX_BYTES) {
            return '';
        }
        if (!self::ensureDir(_PS_IMG_DIR_ . self::IMAGE_DIR, _PS_IMG_DIR_ . 'index.php')) {
            return '';
        }

        $name = 'popup-' . bin2hex(random_bytes(6));
        $width = min((int) $size[0], self::IMAGE_WIDTH);
        $height = (int) round($size[1] * $width / max(1, (int) $size[0]));
        foreach (self::imageFormats() as $format) {
            if (!ImageManager::resize($path, _PS_IMG_DIR_ . self::IMAGE_DIR . $name . '.' . $format, $width, $height, $format, true)) {
                self::deleteImage($name);

                return '';
            }
        }

        return $name;
    }

    /**
     * Image URLs for <picture>: 'sources' (format => URL, without the fallback), 'src', 'width', 'height'.
     *
     * @return array<string, mixed>
     */
    public static function imageSources(string $name): array
    {
        if (!self::isImageName($name)) {
            return [];
        }
        $urls = [];
        foreach (self::imageFormats() as $format) {
            $file = _PS_IMG_DIR_ . self::IMAGE_DIR . $name . '.' . $format;
            if (is_file($file)) {
                $urls[$format] = _PS_IMG_ . self::IMAGE_DIR . $name . '.' . $format;
            }
        }
        if ($urls === []) {
            return [];
        }
        $fallback = $urls['jpg'] ?? $urls['png'] ?? reset($urls);
        $size = @getimagesize(_PS_IMG_DIR_ . self::IMAGE_DIR . basename(parse_url($fallback, PHP_URL_PATH)));
        unset($urls['jpg'], $urls['png']);

        return [
            'sources' => $urls,
            'src' => $fallback,
            'width' => (int) ($size[0] ?? self::IMAGE_WIDTH),
            'height' => (int) ($size[1] ?? 0),
        ];
    }

    public static function deleteImage(string $name): void
    {
        if (!self::isImageName($name)) {
            return;
        }
        foreach (glob(_PS_IMG_DIR_ . self::IMAGE_DIR . $name . '.*') ?: [] as $file) {
            unlink($file);
        }
    }

    /**
     * Moves a PDF in; returns its stored name, '' when the content is not a PDF.
     */
    public static function storeFile(string $path): string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $head = (string) file_get_contents($path, false, null, 0, 5);
        if ('application/pdf' !== $mime || '%PDF-' !== $head || filesize($path) > self::FILE_MAX_BYTES) {
            return '';
        }
        if (!self::ensurePrivateDir()) {
            return '';
        }
        $name = 'file-' . bin2hex(random_bytes(8)) . '.pdf';
        $moved = is_uploaded_file($path) ? move_uploaded_file($path, self::filePath($name)) : copy($path, self::filePath($name));

        return $moved ? $name : '';
    }

    public static function filePath(string $name): string
    {
        return self::privateDir() . basename($name);
    }

    public static function hasFile(string $name): bool
    {
        return self::isFileName($name) && is_file(self::filePath($name));
    }

    public static function deleteFile(string $name): void
    {
        if (self::hasFile($name)) {
            unlink(self::filePath($name));
        }
    }

    /** Removes every image and file; used on uninstall. */
    public static function deleteAll(): void
    {
        foreach (array_merge(glob(_PS_IMG_DIR_ . self::IMAGE_DIR . 'popup-*') ?: [], glob(self::privateDir() . 'file-*.pdf') ?: []) as $file) {
            unlink($file);
        }
    }

    private static function isImageName(string $name): bool
    {
        return (bool) preg_match('/^popup-[0-9a-f]{12}$/', $name);
    }

    private static function isFileName(string $name): bool
    {
        return (bool) preg_match('/^file-[0-9a-f]{16}\.pdf$/', $name);
    }

    private static function privateDir(): string
    {
        return _PS_ROOT_DIR_ . '/var/modules/m4p_advancedpopup/';
    }

    private static function ensurePrivateDir(): bool
    {
        $dir = self::privateDir();
        if (!self::ensureDir($dir, _PS_IMG_DIR_ . 'index.php')) {
            return false;
        }
        if (!is_file($dir . '.htaccess')) {
            file_put_contents($dir . '.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
        }

        return true;
    }

    private static function ensureDir(string $dir, string $guard): bool
    {
        if (is_dir($dir)) {
            return true;
        }
        if (!mkdir($dir, 0755, true)) {
            return false;
        }
        if (is_file($guard)) {
            copy($guard, $dir . 'index.php');
        }

        return true;
    }
}
