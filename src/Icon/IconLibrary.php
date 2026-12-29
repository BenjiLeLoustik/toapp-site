<?php

declare(strict_types=1);

namespace App\Icon;

use App\Entity\WebsiteIcon;
use App\Repository\WebsiteIconRepository;

class IconLibrary
{
    private ?array $icons = null;

    public function __construct(
        private WebsiteIconRepository $repository,
    ) {
    }

    public function find(string $slug): ?WebsiteIcon
    {
        return $this->load()[$slug] ?? null;
    }

    public function all(): array
    {
        return array_values($this->load());
    }

    private function load(): array
    {
        if ($this->icons === null) {
            $this->icons = [];

            foreach ($this->repository->findAllForAdmin() as $icon) {
                $this->icons[$icon->getSlug()] = $icon;
            }
        }

        return $this->icons;
    }
}
