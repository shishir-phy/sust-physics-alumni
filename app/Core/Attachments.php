<?php
declare(strict_types=1);

namespace App\Core;

/**
 * PDF attachments on news posts, events, job posts and Community feed posts.
 *
 * Files are stored OUTSIDE the web root (storage/attachments/YYYY/MM/<random>.pdf) and are only
 * served through /attachments/{id}, which applies the same access rules as the page the file
 * belongs to (e.g. feed and job PDFs need member access). They are checked to really be PDFs
 * and are always sent as application/pdf, so they can never run as code on the server.
 */
final class Attachments
{
    public const TYPES = ['news', 'event', 'job', 'post'];
    public const MAX_PER_ITEM = 5;
    private const DEFAULT_MAX_BYTES = 10 * 1024 * 1024; // 10 MB

    /** Our limit, or the server's upload_max_filesize if that is lower. */
    public static function maxBytes(): int
    {
        $max = (int) config('uploads.pdf_max_bytes', self::DEFAULT_MAX_BYTES);
        $server = ini_bytes((string) ini_get('upload_max_filesize'));
        return $server > 0 ? min($max, $server) : $max;
    }

    public static function maxMb(): string
    {
        return rtrim(rtrim(number_format(self::maxBytes() / 1048576, 1), '0'), '.');
    }

    /** Attachments of one item, in display order. */
    public static function for(string $type, int $ownerId): array
    {
        return DB::all('SELECT * FROM attachments WHERE owner_type = ? AND owner_id = ? ORDER BY sort_order, id', [$type, $ownerId]);
    }

    /** Attachments of many items at once: [owner_id => list]. */
    public static function forMany(string $type, array $ownerIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $ownerIds)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', $ids);
        $out = [];
        foreach (DB::all("SELECT * FROM attachments WHERE owner_type = ? AND owner_id IN ($in) ORDER BY sort_order, id", [$type]) as $a) {
            $out[(int) $a['owner_id']][] = $a;
        }
        return $out;
    }

    /**
     * Check and store the PDFs uploaded in a form field (name="attachments[]").
     * Nothing is linked to an item yet: call attach() once the item is saved, or discard() if the
     * form has other errors. Returns [stored files, list of error messages].
     *
     * @param int $kept attachments the item keeps after this save (for the per-item limit)
     * @return array{0: list<array{path:string,name:string,size:int}>, 1: list<string>}
     */
    public static function fromRequest(string $field = 'attachments', int $kept = 0): array
    {
        $stored = [];
        $errors = [];
        foreach (Upload::files($field) as $file) {
            if ($kept + count($stored) >= self::MAX_PER_ITEM) {
                $errors[] = 'You can attach up to ' . self::MAX_PER_ITEM . ' PDF files.';
                break;
            }
            try {
                $stored[] = self::store($file);
            } catch (\RuntimeException $ex) {
                $errors[] = self::cleanName((string) $file['name']) . ': ' . $ex->getMessage();
            }
        }
        if ($errors) {
            self::discard($stored);
            $stored = [];
        }
        return [$stored, $errors];
    }

    /** @return array{path:string,name:string,size:int} */
    public static function store(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE) {
            throw new \RuntimeException('File is too large. The limit is ' . self::maxMb() . ' MB.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Upload failed. Please try again.');
        }
        $size = (int) $file['size'];
        if ($size > self::maxBytes()) {
            throw new \RuntimeException('File is too large. The limit is ' . self::maxMb() . ' MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $fh = @fopen($file['tmp_name'], 'rb');
        $head = $fh ? (string) fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($mime !== 'application/pdf' || $head !== '%PDF-') {
            throw new \RuntimeException('Only PDF files can be attached.');
        }

        $sub = date('Y/m');
        $dir = BASE_PATH . '/storage/attachments/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create the attachments folder.');
        }
        $rel = $sub . '/' . bin2hex(random_bytes(12)) . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], BASE_PATH . '/storage/attachments/' . $rel)) {
            throw new \RuntimeException('Upload failed. Please try again.');
        }
        @chmod(BASE_PATH . '/storage/attachments/' . $rel, 0640);
        return ['path' => $rel, 'name' => self::cleanName((string) $file['name']), 'size' => $size];
    }

    /** Link stored files to an item, after the ones it already has. */
    public static function attach(string $type, int $ownerId, array $stored, ?int $userId): void
    {
        $sort = (int) DB::value('SELECT COALESCE(MAX(sort_order), 0) FROM attachments WHERE owner_type = ? AND owner_id = ?', [$type, $ownerId]);
        foreach ($stored as $s) {
            DB::insert('attachments', [
                'owner_type'    => $type,
                'owner_id'      => $ownerId,
                'path'          => $s['path'],
                'original_name' => $s['name'],
                'size_bytes'    => $s['size'],
                'uploaded_by'   => $userId,
                'sort_order'    => ++$sort,
                'created_at'    => now(),
            ]);
        }
    }

    /** Remove the ticked attachments (ids from name="delete_attachment[]") of one item. */
    public static function removeTicked(string $type, int $ownerId, array $ids): void
    {
        $ids = array_map('intval', $ids);
        foreach (self::for($type, $ownerId) as $a) {
            if (in_array((int) $a['id'], $ids, true)) {
                self::deleteFile($a['path']);
                DB::query('DELETE FROM attachments WHERE id = ?', [$a['id']]);
            }
        }
    }

    /** How many attachments an item keeps after removing the ticked ones. */
    public static function keptCount(string $type, ?int $ownerId, array $deleteIds): int
    {
        if (!$ownerId) {
            return 0;
        }
        $ids = array_map('intval', $deleteIds);
        return count(array_filter(self::for($type, $ownerId), fn ($a) => !in_array((int) $a['id'], $ids, true)));
    }

    /** Delete every attachment of an item (when the item itself is deleted). */
    public static function deleteAll(string $type, int $ownerId): void
    {
        foreach (self::for($type, $ownerId) as $a) {
            self::deleteFile($a['path']);
        }
        DB::query('DELETE FROM attachments WHERE owner_type = ? AND owner_id = ?', [$type, $ownerId]);
    }

    /** Throw away files stored by fromRequest() that never got linked (the form had errors). */
    public static function discard(array $stored): void
    {
        foreach ($stored as $s) {
            self::deleteFile($s['path']);
        }
    }

    /** Absolute path of a stored attachment, or null if it is missing or the path looks wrong. */
    public static function path(?string $rel): ?string
    {
        if (!$rel || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{24}\.pdf$#', $rel)) {
            return null;
        }
        $abs = BASE_PATH . '/storage/attachments/' . $rel;
        return is_file($abs) ? $abs : null;
    }

    public static function url(array $a): string
    {
        return url('/attachments/' . (int) $a['id']);
    }

    public static function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }

    /** A safe display/download name that always ends in .pdf. */
    public static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"\\\\\/:*?<>|]+/u', '', $name) ?? '';
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $base = preg_replace('/\.pdf$/i', '', $name) ?? '';
        $base = mb_substr(trim($base, " .\t"), 0, 150);
        return ($base !== '' ? $base : 'document') . '.pdf';
    }

    private static function deleteFile(string $rel): void
    {
        if ($abs = self::path($rel)) {
            @unlink($abs);
        }
    }
}
