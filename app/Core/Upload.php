<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Safe file uploads. Images are re-encoded with GD, which strips anything hidden inside them.
 * Files get random names and are stored under public/uploads/<folder>/YYYY/MM/.
 */
final class Upload
{
    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @return string path relative to public/uploads */
    public static function image(array $file, string $folder, int $maxWidth = 1600): string
    {
        self::checkBasic($file);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::IMAGE_TYPES[$mime])) {
            throw new \RuntimeException('Please upload a JPG, PNG or WebP image.');
        }
        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png'  => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
        };
        if (!$src) {
            throw new \RuntimeException('That image could not be read. Please try another file.');
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w > $maxWidth) {
            $nh = (int) round($h * $maxWidth / $w);
            $dst = imagecreatetruecolor($maxWidth, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        }
        [$rel, $abs] = self::target($folder, 'jpg');
        // Flatten onto white so transparent PNGs look right as JPG.
        $out = imagecreatetruecolor(imagesx($src), imagesy($src));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopy($out, $src, 0, 0, 0, 0, imagesx($src), imagesy($src));
        imagejpeg($out, $abs, 85);
        imagedestroy($src);
        imagedestroy($out);
        return $rel;
    }

    /** Images or PDF (for payment receipts). */
    public static function document(array $file, string $folder): string
    {
        self::checkBasic($file);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (isset(self::IMAGE_TYPES[$mime])) {
            return self::image($file, $folder, 2000);
        }
        if ($mime !== 'application/pdf') {
            throw new \RuntimeException('Please upload a JPG, PNG, WebP or PDF file.');
        }
        [$rel, $abs] = self::target($folder, 'pdf');
        if (!move_uploaded_file($file['tmp_name'], $abs)) {
            throw new \RuntimeException('Upload failed. Please try again.');
        }
        return $rel;
    }

    /**
     * Payment receipt (image or PDF), stored OUTSIDE the web root in storage/receipts so it can
     * only be opened through a permission-checked route. Images are re-encoded like other uploads.
     * @return string path relative to storage/receipts
     */
    public static function receipt(array $file): string
    {
        self::checkBasic($file);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $sub = date('Y/m');
        $dir = BASE_PATH . '/storage/receipts/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create the receipts folder.');
        }
        $name = bin2hex(random_bytes(12));
        if ($mime === 'application/pdf') {
            if (!move_uploaded_file($file['tmp_name'], "$dir/$name.pdf")) {
                throw new \RuntimeException('Upload failed. Please try again.');
            }
            return "$sub/$name.pdf";
        }
        if (!isset(self::IMAGE_TYPES[$mime])) {
            throw new \RuntimeException('Please upload the receipt as a JPG, PNG, WebP or PDF file.');
        }
        // Reuse the public image pipeline, then move the result into storage.
        $rel = self::image($file, 'tmp', 2000);
        rename(BASE_PATH . '/public/uploads/' . $rel, "$dir/$name.jpg");
        return "$sub/$name.jpg";
    }

    /** Absolute path of a stored receipt, or null if it doesn't exist. */
    public static function receiptPath(?string $rel): ?string
    {
        if (!$rel || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{24}\.(jpg|pdf)$#', $rel)) {
            return null;
        }
        $abs = BASE_PATH . '/storage/receipts/' . $rel;
        return is_file($abs) ? $abs : null;
    }

    public static function delete(?string $rel): void
    {
        if ($rel && !str_contains($rel, '..')) {
            $abs = BASE_PATH . '/public/uploads/' . $rel;
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
    }

    private static function checkBasic(array $file): void
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Upload failed. Please try again with a smaller file.');
        }
        if ($file['size'] > (int) config('uploads.max_bytes', 3145728)) {
            throw new \RuntimeException('File is too large. The limit is ' . round(config('uploads.max_bytes') / 1048576, 1) . ' MB.');
        }
    }

    /** @return array{0:string,1:string} [relative, absolute] */
    private static function target(string $folder, string $ext): array
    {
        $sub = preg_replace('/[^a-z0-9_-]/', '', $folder) . '/' . date('Y/m');
        $dir = BASE_PATH . '/public/uploads/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create upload folder.');
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        return [$sub . '/' . $name, $dir . '/' . $name];
    }
}
