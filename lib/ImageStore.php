<?php

declare(strict_types=1);

/** Хранилище загруженных изображений. */
final class ImageStore
{
    public static function all(): array
    {
        return Database::pdo()
            ->query('SELECT * FROM images ORDER BY uploaded_at DESC')
            ->fetchAll();
    }

    public static function publicUrl(array $image): string
    {
        return UPLOAD_URL . '/' . rawurlencode($image['filename']);
    }

    /**
     * Сохранение загруженного файла ($_FILES запись).
     * @return array{ok:bool, error?:string, image?:array}
     */
    public static function storeUploaded(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Файл не был загружен.'];
        }
        if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
            return ['ok' => false, 'error' => 'Файл превышает 8 МБ.'];
        }

        $tmp = $file['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);

        if (!isset(ALLOWED_IMAGE_TYPES[$mime])) {
            return ['ok' => false, 'error' => 'Недопустимый тип файла. Разрешены JPG, PNG, GIF, WebP, SVG.'];
        }

        $ext = ALLOWED_IMAGE_TYPES[$mime];
        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = UPLOAD_DIR . '/' . $filename;

        if (!move_uploaded_file($tmp, $dest) && !rename($tmp, $dest)) {
            return ['ok' => false, 'error' => 'Не удалось сохранить файл.'];
        }

        [$w, $h] = self::dimensions($dest, $mime);

        return self::record($filename, (string) ($file['name'] ?? $filename), $mime, (int) filesize($dest), $w, $h);
    }

    /** Сохранение изображения из data-URI (например, вставка в редактор). */
    public static function storeDataUri(string $dataUri, string $name = 'pasted'): array
    {
        if (!preg_match('#^data:([\w/+.-]+);base64,(.+)$#s', $dataUri, $m)) {
            return ['ok' => false, 'error' => 'Некорректные данные изображения.'];
        }
        $mime = strtolower($m[1]);
        if (!isset(ALLOWED_IMAGE_TYPES[$mime])) {
            return ['ok' => false, 'error' => 'Недопустимый тип изображения.'];
        }
        $bytes = base64_decode($m[2], true);
        if ($bytes === false || strlen($bytes) > MAX_UPLOAD_BYTES) {
            return ['ok' => false, 'error' => 'Файл повреждён или слишком велик.'];
        }
        $ext = ALLOWED_IMAGE_TYPES[$mime];
        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = UPLOAD_DIR . '/' . $filename;
        file_put_contents($dest, $bytes);
        [$w, $h] = self::dimensions($dest, $mime);
        return self::record($filename, $name, $mime, strlen($bytes), $w, $h);
    }

    public static function delete(int $id): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT filename FROM images WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            @unlink(UPLOAD_DIR . '/' . $row['filename']);
            $pdo->prepare('DELETE FROM images WHERE id = ?')->execute([$id]);
        }
    }

    private static function dimensions(string $path, string $mime): array
    {
        if ($mime === 'image/svg+xml') {
            return [0, 0];
        }
        $info = @getimagesize($path);
        return $info ? [(int) $info[0], (int) $info[1]] : [0, 0];
    }

    private static function record(string $filename, string $name, string $mime, int $bytes, int $w, int $h): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO images (filename, original_name, mime, bytes, width, height, uploaded_at)
             VALUES (:f, :n, :m, :b, :w, :h, :u)'
        );
        $stmt->execute([
            'f' => $filename, 'n' => $name, 'm' => $mime, 'b' => $bytes,
            'w' => $w, 'h' => $h, 'u' => date('c'),
        ]);
        $id = (int) $pdo->lastInsertId();
        $image = [
            'id' => $id, 'filename' => $filename, 'original_name' => $name,
            'mime' => $mime, 'bytes' => $bytes, 'width' => $w, 'height' => $h,
        ];
        $image['url'] = self::publicUrl($image);
        return ['ok' => true, 'image' => $image];
    }
}
