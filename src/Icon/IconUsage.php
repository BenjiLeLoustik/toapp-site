<?php

declare(strict_types=1);

namespace App\Icon;

use App\Entity\AdminRole;
use App\Entity\AdminTaskSpace;
use App\Entity\Category;
use App\Entity\ContactDetail;
use App\Entity\ContactSubject;
use App\Entity\EstablishmentAmenity;
use App\Entity\EstablishmentType;
use App\Entity\EventOption;
use App\Entity\ProviderCategory;
use App\Entity\WebsiteIcon;
use App\Entity\WebsiteSocialLink;
use App\Icon\Enum\Icon;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class IconUsage
{
    private const ENTITIES = [
        AdminRole::class,
        AdminTaskSpace::class,
        Category::class,
        ContactDetail::class,
        ContactSubject::class,
        EstablishmentAmenity::class,
        EstablishmentType::class,
        EventOption::class,
        ProviderCategory::class,
        WebsiteSocialLink::class,
    ];

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function count(WebsiteIcon $icon): int
    {
        $total = Icon::tryFrom($icon->getReference()) === null ? 0 : 1;

        foreach (self::ENTITIES as $class) {
            $total += $this->entityManager->getRepository($class)->count(['icon' => $icon->getReference()]);
        }

        return $total;
    }

    public function counts(array $icons): array
    {
        $counts = [];

        foreach ($icons as $icon) {
            $counts[$icon->getId()] = $this->count($icon);
        }

        return $counts;
    }
}
