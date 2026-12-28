<?php

declare(strict_types=1);

namespace App\Pwa;

use App\Website\WebsiteContext;
use GdImage;
use NeoPHP\Component\Container\Attribute\Autowire;

class AppIcon
{
    public const SIZES = [180, 192, 512];

    private const GRID = 48;

    private const LOGO_RATIO = 0.7;

    private const BACKGROUND = [49, 46, 129];

    private const LIGHT = [251, 191, 36];

    private const WHITE = [255, 255, 255];

    private const SHAPES = [
        [self::LIGHT, 13, 13, 24, 18],
        [self::LIGHT, 19, 18, 24, 35],
        [self::WHITE, 24, 13, 35, 18],
        [self::WHITE, 24, 18, 29, 35],
    ];

    public function __construct(
        private WebsiteContext $website,
        #[Autowire(param: 'kernel.public_path')]
        private string $publicPath,
    ) {
    }

    public function render(int $size): string
    {
        $image = imagecreatetruecolor($size, $size);
        $logo = $this->logo();

        $logo === null ? $this->draw($image, $size) : $this->place($image, $logo, $size);

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    private function draw(GdImage $image, int $size): void
    {
        $scale = $size / self::GRID;
        imagefill($image, 0, 0, $this->color($image, self::BACKGROUND));

        foreach (self::SHAPES as [$color, $left, $top, $right, $bottom]) {
            imagefilledrectangle(
                $image,
                (int) round($left * $scale),
                (int) round($top * $scale),
                (int) round($right * $scale) - 1,
                (int) round($bottom * $scale) - 1,
                $this->color($image, $color),
            );
        }
    }

    private function place(GdImage $image, GdImage $logo, int $size): void
    {
        imagefill($image, 0, 0, $this->color($image, self::WHITE));
        $ratio = $size * self::LOGO_RATIO / max(imagesx($logo), imagesy($logo));
        $width = max(1, (int) round(imagesx($logo) * $ratio));
        $height = max(1, (int) round(imagesy($logo) * $ratio));
        imagecopyresampled(
            $image,
            $logo,
            intdiv($size - $width, 2),
            intdiv($size - $height, 2),
            0,
            0,
            $width,
            $height,
            imagesx($logo),
            imagesy($logo),
        );
    }

    private function logo(): ?GdImage
    {
        $path = (string) parse_url((string) $this->website->favicon(), PHP_URL_PATH);
        $file = rtrim($this->publicPath, '/') . $path;

        if ($path === '' || str_contains($path, '..') || !is_file($file)) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($file));

        return $image === false ? null : $image;
    }

    private function color(GdImage $image, array $color): int
    {
        return (int) imagecolorallocate($image, ...$color);
    }
}
