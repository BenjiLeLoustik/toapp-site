<?php

declare(strict_types=1);

namespace App\Icon;

use App\Entity\WebsiteIcon;
use App\Icon\Enum\IconPack;
use App\Repository\WebsiteIconRepository;

class IconLibrary
{
    private ?array $icons = null;

    public function __construct(
        private WebsiteIconRepository $repository,
    ) {
    }

    public function find(IconPack $pack, string $slug): ?WebsiteIcon
    {
        return $this->load()[$pack->value][$slug] ?? null;
    }

    public function all(IconPack $pack): array
    {
        return array_values($this->load()[$pack->value] ?? []);
    }

    private function load(): array
    {
        if ($this->icons === null) {
            $this->icons = [];

            foreach ($this->repository->findAllForAdmin() as $icon) {
                $this->icons[$icon->getPack()->value][$icon->getSlug()] = $icon;
            }
        }

        return $this->icons;
    }
}
