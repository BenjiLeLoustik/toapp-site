<?php

declare(strict_types=1);

namespace App\Provider;

use App\Entity\Event;
use App\Entity\Provider;
use App\Entity\ProviderCategory;
use App\Helper\GeoHelper;
use App\Repository\ProviderCategoryRepository;
use App\Repository\ProviderRepository;
use App\Repository\ProviderReviewRepository;

class ProviderSuggester
{
    public function __construct(
        private ProviderRepository $providers,
        private ProviderCategoryRepository $categories,
        private ProviderAvailability $availability,
        private ProviderReviewRepository $reviews,
    ) {
    }

    public function suggest(Event $event): array
    {
        $needs = $event->getNeedList();
        $providers = $this->covering($event, $needs);
        $needs = $needs === [] ? $this->offered($providers) : $needs;
        $free = $this->availability->free(array_values($providers), $event->getStartsAt(), $event->getEndsAt());
        $ratings = $this->reviews->ratings(array_map(static fn (Provider $provider): int => $provider->getId(), $free));
        $groups = [];

        foreach ($needs as $need) {
            $skilled = array_filter($providers, static fn (Provider $provider): bool => $provider->hasCategory($need));
            $available = array_filter($free, static fn (Provider $provider): bool => $provider->hasCategory($need));
            $rows = array_map(fn (Provider $provider): array => [
                'provider' => $provider,
                'distance' => $this->availability->distance($provider, $event),
                'rating' => $ratings[$provider->getId()] ?? null,
            ], array_values($available));
            usort($rows, static fn (array $a, array $b): int => $a['distance'] <=> $b['distance']);

            $groups[] = [
                'category' => $need,
                'rows' => $rows,
                'busy' => count($skilled) - count($available),
            ];
        }

        return $groups;
    }

    private function offered(array $providers): array
    {
        return array_values(array_filter(
            $this->categories->findEnabled(),
            static fn (ProviderCategory $category): bool => array_filter(
                $providers,
                static fn (Provider $provider): bool => $provider->hasCategory($category),
            ) !== [],
        ));
    }

    private function covering(Event $event, array $needs): array
    {
        if (!GeoHelper::isValidCoordinates($event->getLatitude(), $event->getLongitude())) {
            return [];
        }

        $ids = array_map(static fn (ProviderCategory $category): int => $category->getId(), $needs);

        return array_filter(
            $this->providers->findCovering($event->getLatitude(), $ids),
            fn (Provider $provider): bool => !$provider->isOwnedBy($event->getOrganizer())
                && !$provider->getOwner()->isBlocked()
                && $this->availability->covers($provider, $event),
        );
    }
}
