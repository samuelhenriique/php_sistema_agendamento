<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Salva fotos enviadas pelo painel já otimizadas para o celular:
 * no máximo 1600px no maior lado, JPEG qualidade 82, sem metadados (EXIF/GPS).
 */
class ImageUploader
{
    public const MAX_SIDE = 1600;

    public static function store(UploadedFile $file, string $dir): string
    {
        // Sem a extensão GD (algumas instalações locais): guarda a foto original, sem reduzir.
        if (! function_exists('imagecreatefromstring')) {
            $ext = in_array($e = strtolower($file->guessExtension() ?: 'jpg'), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? $e : 'jpg';

            return $file->storeAs(trim($dir, '/'), Str::uuid().'.'.$ext, 'public');
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $source) {
            throw new RuntimeException('Não foi possível ler a imagem.');
        }

        $source = self::fixOrientation($source, $file);
        [$w, $h] = [imagesx($source), imagesy($source)];
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        [$nw, $nh] = [(int) round($w * $scale), (int) round($h * $scale)];

        $target = imagecreatetruecolor($nw, $nh);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($target, null, 82);
        $jpeg = ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        $path = trim($dir, '/').'/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $jpeg);

        return $path;
    }

    /** Fotos de celular vêm "deitadas" com a rotação só no EXIF. */
    private static function fixOrientation(\GdImage $image, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;

        return match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }
}
