<?php
declare(strict_types=1);

namespace App\Core\Storage;

use App\Core\Database;
use Ramsey\Uuid\Uuid;

/**
 * Ficheros privados en STORAGE_PATH (fuera de public). Todo binario se registra
 * en la tabla `files`; solo FileController lo sirve, comprobando permisos.
 *
 * Imágenes: se reescriben con GD (corrige orientación EXIF y elimina metadatos
 * como la ubicación GPS), máx. 1600 px, WebP; miniatura de 400 px.
 */
final class FileStore
{
    public const KIND_DIR = [
        'receipt'      => 'tickets',
        'item_photo'   => 'items',
        'damage_photo' => 'items',
        'policy'       => 'polizas',
        'vault'        => 'vault',
        'report'       => 'reports',
        'brand'        => 'brand',
        'avatar'       => 'items',
    ];
    public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    public const MAX_SIDE = 1600;
    public const THUMB_SIDE = 400;

    /**
     * Guarda un fichero subido ($_FILES[x]).
     * @param string[] $allowedMimes
     * @return array fila de `files`
     * @throws UploadException con una clave de traducción
     */
    public static function storeUpload(int $tenantId, ?int $ownerUserId, string $kind, array $upload, array $allowedMimes): array
    {
        $err = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new UploadException('upload.too_big');
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
            throw new UploadException('upload.missing');
        }
        return self::storePath($tenantId, $ownerUserId, $kind, (string) $upload['tmp_name'], $allowedMimes, (string) ($upload['name'] ?? ''));
    }

    /** Igual que storeUpload pero desde una ruta local (tests, importaciones). */
    public static function storePath(int $tenantId, ?int $ownerUserId, string $kind, string $tmp, array $allowedMimes, string $originalName = ''): array
    {
        $maxBytes = (int) env('UPLOAD_MAX_MB', 15) * 1024 * 1024;
        $size = (int) @filesize($tmp);
        if ($size <= 0) {
            throw new UploadException('upload.missing');
        }
        if ($size > $maxBytes) {
            throw new UploadException('upload.too_big');
        }

        // Tipo real por contenido, nunca por extensión ni por lo que diga el navegador
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (in_array($mime, ['image/heic', 'image/heif'], true)) {
            throw new UploadException('upload.heic');
        }
        if (!in_array($mime, $allowedMimes, true)) {
            throw new UploadException('upload.bad_type');
        }

        $uuid = Uuid::uuid4()->toString();
        $rel = sprintf('%s/%d/%s/%s', self::KIND_DIR[$kind] ?? 'tmp', $tenantId, date('Y/m'), $uuid);
        $dir = dirname(storage_path($rel));
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException("No se pudo crear $dir");
        }

        $width = $height = null;
        $thumbRel = null;
        if (in_array($mime, self::IMAGE_MIMES, true)) {
            $img = self::loadImage($tmp, $mime);
            if (!$img) {
                throw new UploadException('upload.bad_type');
            }
            $main = self::fit($img, self::MAX_SIDE);
            $path = $rel . '.webp';
            self::saveWebp($main, storage_path($path), 82);
            $width = imagesx($main);
            $height = imagesy($main);

            $thumb = self::fit($main, self::THUMB_SIDE);
            $thumbRel = $rel . '_t.webp';
            self::saveWebp($thumb, storage_path($thumbRel), 75);
            $mime = 'image/webp';
            unset($img, $main, $thumb);
        } else {
            $path = $rel . '.pdf';
            if (!copy($tmp, storage_path($path))) {
                throw new \RuntimeException('No se pudo guardar el fichero');
            }
        }

        $abs = storage_path($path);
        $bytes = (int) filesize($abs) + ($thumbRel ? (int) filesize(storage_path($thumbRel)) : 0);

        $id = Database::insert('files', [
            'uuid'          => $uuid,
            'tenant_id'     => $tenantId,
            'owner_user_id' => $ownerUserId,
            'kind'          => $kind,
            'disk'          => 'local',
            'path'          => $path,
            'original_name' => $originalName !== '' ? mb_substr(basename($originalName), 0, 255) : null,
            'mime'          => $mime,
            'size_bytes'    => $bytes,
            'sha256'        => hash_file('sha256', $abs),
            'width'         => $width,
            'height'        => $height,
            'thumb_path'    => $thumbRel,
        ]);
        Database::exec('UPDATE tenants SET storage_used_bytes = storage_used_bytes + ? WHERE id = ?', [$bytes, $tenantId]);

        return Database::one('SELECT * FROM files WHERE id = ?', [$id]) ?? [];
    }

    public static function absolutePath(array $file, bool $thumb = false): string
    {
        $rel = $thumb && !empty($file['thumb_path']) ? $file['thumb_path'] : $file['path'];
        $abs = storage_path((string) $rel);
        // defensa en profundidad: la ruta debe quedar dentro de storage/
        $real = realpath($abs);
        $root = realpath(storage_path());
        if ($real === false || $root === false || !str_starts_with($real, $root)) {
            throw new \RuntimeException('Ruta de fichero no válida');
        }
        return $real;
    }

    /** Lee una imagen y aplica la orientación EXIF (las fotos de móvil vienen giradas). */
    /**
     * CSP de un fichero servido: sin scripts ni recursos externos. Los PDF van sin
     * «sandbox» porque hay lectores de PDF para Chrome que no pueden abrirlos con él;
     * el visor ya los ejecuta fuera de nuestro origen.
     */
    public static function csp(string $mime): string
    {
        $csp = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'none'";
        return $mime === 'application/pdf' ? $csp : $csp . '; sandbox';
    }

    private static function loadImage(string $path, string $mime): \GdImage|false
    {
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default      => false,
        };
        if ($img && $mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $img = match ($o) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            };
        }
        return $img;
    }

    private static function fit(\GdImage $img, int $max): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));   // fondo blanco para PNG con transparencia
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $out;
    }

    private static function saveWebp(\GdImage $img, string $abs, int $quality): void
    {
        if (!imagewebp($img, $abs, $quality)) {
            throw new \RuntimeException('No se pudo escribir la imagen');
        }
    }
}
