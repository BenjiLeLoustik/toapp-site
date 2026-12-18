<?php

declare(strict_types=1);

namespace App\Service;

use App\Helper\StringHelper;
use App\Shared\Exception\BadRequestException;
use Closure;
use FilesystemIterator;
use GdImage;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Component\Http\Request\UploadedFile;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ImageStorage
{
    private const MAX_PIXELS = 40_000_000;

    private const MEMORY_LIMIT = '512M';

    private const QUALITY = 85;

    private const WEBP = 'webp';

    private const PNG = 'png';

    private const UPLOAD_DIRECTORY = 'uploads';

    public function __construct(
        #[Autowire(param: 'kernel.public_path')]
        private string $publicPath,
    ) {
    }

    public function storeCropped(UploadedFile $file, string $directory, int $width, int $height): string
    {
        return $this->storeCroppedFile($file->getPath(), $directory, $width, $height);
    }

    public function storeCroppedFile(string $path, string $directory, int $width, int $height): string
    {
        return $this->store($path, $directory, self::WEBP, fn (GdImage $image): GdImage => $this->crop($image, $width, $height));
    }

    public function storeContained(UploadedFile $file, string $directory, int $width, int $height): string
    {
        return $this->store($file->getPath(), $directory, self::PNG, fn (GdImage $image): GdImage => $this->contain($image, $width, $height));
    }

    private function store(string $path, string $directory, string $format, Closure $transform): string
    {
        $size = @getimagesize($path);

        if ($size === false || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            throw new BadRequestException('image.unreadable');
        }

        $memoryLimit = ini_set('memory_limit', self::MEMORY_LIMIT);

        try {
            $source = @imagecreatefromstring((string) file_get_contents($path));

            if ($source === false) {
                throw new BadRequestException('image.unreadable');
            }

            $image = $transform($this->orient($source, $path, $size[2]));
            $target = $this->publicPath . '/' . $directory;

            if (!is_dir($target)) {
                mkdir($target, 0755, true);
            }

            $name = StringHelper::token() . '.' . $format;

            $saved = $format === self::PNG
                ? imagepng($image, $target . '/' . $name)
                : imagewebp($image, $target . '/' . $name, self::QUALITY);

            if (!$saved) {
                throw new BadRequestException('image.unreadable');
            }
        } finally {
            unset($source, $image);

            if ($memoryLimit !== false) {
                ini_set('memory_limit', $memoryLimit);
            }
        }

        return '/' . $directory . '/' . $name;
    }

    public function clear(): void
    {
        $directory = $this->publicPath . '/' . self::UPLOAD_DIRECTORY;

        if (!is_dir($directory)) {
            return;
        }

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file->isFile() && !str_starts_with($file->getFilename(), '.')) {
                @unlink($file->getPathname());
            }
        }
    }

    public function remove(?string $path, string $directory): void
    {
        if ($path === null || !str_starts_with($path, '/' . $directory . '/')) {
            return;
        }

        $file = $this->publicPath . '/' . $directory . '/' . basename($path);

        if (is_file($file)) {
            unlink($file);
        }
    }

    private function orient(GdImage $image, string $path, int $type): GdImage
    {
        $exif = $type === IMAGETYPE_JPEG ? @exif_read_data($path) : false;
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function crop(GdImage $source, int $width, int $height): GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $ratio = $width / $height;
        $cropWidth = max(1, (int) min($sourceWidth, round($sourceHeight * $ratio)));
        $cropHeight = max(1, (int) min($sourceHeight, round($sourceWidth / $ratio)));

        return $this->resample($source, $cropWidth, $cropHeight, min(1, $width / $cropWidth));
    }

    private function contain(GdImage $source, int $width, int $height): GdImage
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        return $this->resample($source, $sourceWidth, $sourceHeight, min(1, $width / $sourceWidth, $height / $sourceHeight));
    }

    private function resample(GdImage $source, int $cropWidth, int $cropHeight, float $scale): GdImage
    {
        $targetWidth = max(1, (int) round($cropWidth * $scale));
        $targetHeight = max(1, (int) round($cropHeight * $scale));

        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            intdiv(imagesx($source) - $cropWidth, 2),
            intdiv(imagesy($source) - $cropHeight, 2),
            $targetWidth,
            $targetHeight,
            $cropWidth,
            $cropHeight,
        );

        return $target;
    }
}
