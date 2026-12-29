<?php

declare(strict_types=1);

namespace App\Icon;

use App\Entity\WebsiteIcon;
use App\Helper\StringHelper;
use App\Icon\Enum\IconPack;
use App\Repository\WebsiteIconRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Request\UploadedFile;

class IconManager
{
    public const SVG_MAX_LENGTH = 50000;

    private const SLUG_MAX_LENGTH = 34;

    private const DEFAULT_SLUG = 'icon';

    public function __construct(
        private WebsiteIconRepository $icons,
        private SvgSanitizer $sanitizer,
        private IconUsage $usage,
    ) {
    }

    public function find(int $id): WebsiteIcon
    {
        return $this->icons->find($id) ?? throw new NotFoundException('website_icon.not_found');
    }

    public function data(WebsiteIcon $icon): array
    {
        return [
            'name' => $icon->getName(),
            'author' => $icon->getAuthor(),
            'colored' => $icon->isColored(),
        ];
    }

    public function create(array $data, ?UploadedFile $file): void
    {
        $pack = IconPack::tryFrom((string) $data['pack']);

        if ($pack === null || !$pack->isStored()) {
            throw new BadRequestException('website_icon.invalid_pack');
        }

        $source = $this->source($data, $file) ?? throw new BadRequestException('website_icon.missing');
        $icon = (new WebsiteIcon())
            ->setPack($pack)
            ->setSlug($this->slug($pack, (string) $data['name']))
            ->setSvg($this->sanitize($source, (bool) $data['colored']));

        $this->save($icon, $data);
    }

    public function update(WebsiteIcon $icon, array $data, ?UploadedFile $file): void
    {
        $colored = (bool) $data['colored'];
        $source = $this->source($data, $file);

        if ($source === null && $colored && !$icon->isColored()) {
            throw new BadRequestException('website_icon.colors_lost');
        }

        if ($source !== null || $colored !== $icon->isColored()) {
            $icon->setSvg($this->sanitize($source ?? $icon->getSvg(), $colored));
        }

        $this->save($icon, $data);
    }

    public function delete(WebsiteIcon $icon): void
    {
        $count = $this->usage->count($icon);

        if ($count > 0) {
            throw new BadRequestException('website_icon.in_use', ['count' => $count]);
        }

        $this->icons->delete($icon, true);
    }

    private function save(WebsiteIcon $icon, array $data): void
    {
        $this->icons->save(
            $icon
                ->setName((string) $data['name'])
                ->setAuthor($data['author'] ?? null)
                ->setColored((bool) $data['colored']),
            true,
        );
    }

    private function source(array $data, ?UploadedFile $file): ?string
    {
        if ($file !== null) {
            if (!$file->isValid() || $file->getSize() > self::SVG_MAX_LENGTH) {
                throw new BadRequestException('website_icon.invalid_file');
            }

            return (string) file_get_contents($file->getPath());
        }

        return trim((string) ($data['svg'] ?? '')) ?: null;
    }

    private function sanitize(string $source, bool $colored): string
    {
        $svg = $this->sanitizer->sanitize($source, $colored);

        return $svg !== null && strlen($svg) <= self::SVG_MAX_LENGTH
            ? $svg
            : throw new BadRequestException('website_icon.invalid_svg');
    }

    private function slug(IconPack $pack, string $name): string
    {
        $base = trim(substr(StringHelper::slug($name), 0, self::SLUG_MAX_LENGTH), '-') ?: self::DEFAULT_SLUG;
        $slug = $base;

        for ($suffix = 2; $this->icons->count(['pack' => $pack, 'slug' => $slug]) > 0; $suffix++) {
            $slug = $base . '-' . $suffix;
        }

        return $slug;
    }
}
