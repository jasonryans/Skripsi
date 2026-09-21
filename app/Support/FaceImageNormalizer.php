<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Symfony\Component\Process\Process;

class FaceImageNormalizer
{
    private const MAX_DIMENSION = 1920;

    /**
     * Convert HEIC/HEIF uploads to JPEG so the face-recognition API receives a
     * format that OpenCV can read consistently.
     *
     * @return array{path: string, filename: string, temporary_path: ?string}
     */
    public function normalize(UploadedFile $image): array
    {
        $sourcePath = $image->getRealPath();

        if ($sourcePath === false) {
            throw new RuntimeException('File foto tidak dapat dibaca. Silakan pilih ulang foto tersebut.');
        }

        if (! $this->isHeic($image)) {
            return [
                'path' => $sourcePath,
                'filename' => $image->getClientOriginalName(),
                'temporary_path' => null,
            ];
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'face-');

        if ($temporaryPath === false) {
            throw new RuntimeException('Gagal menyiapkan file sementara untuk foto HEIC.');
        }

        @unlink($temporaryPath);
        $jpegPath = $temporaryPath.'.jpg';

        try {
            $this->convertHeicToJpeg($sourcePath, $jpegPath);
        } catch (\Throwable $exception) {
            @unlink($jpegPath);

            throw new RuntimeException(
                'Foto HEIC tidak dapat dikonversi. Gunakan foto JPEG atau hubungi pengelola server.',
                previous: $exception,
            );
        }

        return [
            'path' => $jpegPath,
            'filename' => pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME).'.jpg',
            'temporary_path' => $jpegPath,
        ];
    }

    private function isHeic(UploadedFile $image): bool
    {
        return in_array(strtolower($image->getClientOriginalExtension()), ['heic', 'heif'], true)
            || in_array($image->getMimeType(), ['image/heic', 'image/heif'], true);
    }

    private function convertHeicToJpeg(string $sourcePath, string $jpegPath): void
    {
        if (extension_loaded('imagick')) {
            $this->convertWithImagick($sourcePath, $jpegPath);

            return;
        }

        if (PHP_OS_FAMILY === 'Darwin' && is_executable('/usr/bin/sips')) {
            $process = new Process([
                '/usr/bin/sips',
                '--resampleHeightWidthMax', (string) self::MAX_DIMENSION,
                '--setProperty', 'formatOptions', '85',
                '-s', 'format', 'jpeg',
                $sourcePath,
                '--out', $jpegPath,
            ]);
            $process->setTimeout(30);
            $process->mustRun();

            if (is_file($jpegPath) && filesize($jpegPath) > 0) {
                return;
            }
        }

        throw new RuntimeException('Server belum memiliki konverter HEIC yang didukung.');
    }

    private function convertWithImagick(string $sourcePath, string $jpegPath): void
    {
        $image = new \Imagick($sourcePath);
        $image->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
        $image->thumbnailImage(self::MAX_DIMENSION, self::MAX_DIMENSION, true, true);
        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(85);
        $image->stripImage();
        $image->writeImage($jpegPath);
        $image->clear();
        $image->destroy();

        if (! is_file($jpegPath) || filesize($jpegPath) === 0) {
            throw new RuntimeException('Konversi HEIC dengan Imagick gagal.');
        }
    }
}
