<?php

declare(strict_types=1);

namespace App\Icon\Pack;

use App\Entity\WebsiteIconPack;
use App\Icon\Enum\IconPack;
use App\Icon\IconRenderer;
use App\Repository\WebsiteIconPackRepository;
use App\Shared\Exception\NotFoundException;

class IconSearch
{
    public const LIMIT = 50;

    private const MAX_WORDS = 4;

    private const MAX_TERMS = 15;

    private const TERM_MAX_LENGTH = 40;

    public function __construct(
        private WebsiteIconPackRepository $packs,
        private IconRenderer $icons,
    ) {
    }

    public function packs(): array
    {
        return array_values(array_filter(
            $this->packs->findEnabled(),
            fn (WebsiteIconPack $pack): bool => $pack->isInstalled()
                || !(IconPack::tryFrom($pack->getSlug())?->isStored() ?? false)
                || $this->icons->builder($pack->getSlug())->search([], 1)['total'] > 0,
        ));
    }

    public function search(string $slug, string $query): array
    {
        if ($this->packs->count(['slug' => $slug, 'enabled' => true]) === 0) {
            throw new NotFoundException('icon_pack.not_found');
        }

        return $this->icons->builder($slug)->search($this->words($query), self::LIMIT);
    }

    private function words(string $query): array
    {
        $words = [];

        foreach (array_slice(preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, self::MAX_WORDS) as $group) {
            $terms = array_map(
                static fn (string $term): string => substr((string) preg_replace('/[^a-z0-9-]+/', '', strtolower($term)), 0, self::TERM_MAX_LENGTH),
                array_slice(explode('|', $group), 0, self::MAX_TERMS),
            );
            $terms = array_values(array_filter($terms, static fn (string $term): bool => $term !== ''));

            if ($terms !== []) {
                $words[] = $terms;
            }
        }

        return $words;
    }
}
