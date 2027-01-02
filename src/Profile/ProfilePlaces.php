<?php

declare(strict_types=1);

namespace App\Profile;

use App\Entity\Establishment;
use App\Entity\Provider;
use App\Entity\User;
use App\Repository\EstablishmentRepository;
use App\Repository\EstablishmentReviewRepository;
use App\Repository\ProviderReviewRepository;
use NeoPHP\Component\Routing\RoutingManagerInterface;

class ProfilePlaces
{
    public function __construct(
        private EstablishmentRepository $establishments,
        private EstablishmentReviewRepository $establishmentReviews,
        private ProviderReviewRepository $providerReviews,
        private RoutingManagerInterface $routing,
    ) {
    }

    public function list(User $user, ?Provider $provider): array
    {
        $places = array_map($this->establishment(...), $this->establishments->findApprovedForOwner($user));

        return $provider === null ? $places : [$this->provider($provider), ...$places];
    }

    private function establishment(Establishment $establishment): array
    {
        return [
            'name' => $establishment->getName(),
            'url' => $this->routing->generate('establishment_show', ['slug' => $establishment->getSlug()]),
            'type' => $establishment->getType()?->getName(),
            'icon' => $establishment->getType()?->getIcon(),
            'city' => $establishment->getCityName(),
            'cover' => $establishment->getCoverPath(),
            'logo' => $establishment->getLogoPath(),
            'text' => $establishment->getTagline(),
            'verified' => true,
            'rating' => $this->establishmentReviews->summary($establishment),
        ];
    }

    private function provider(Provider $provider): array
    {
        return [
            'name' => $provider->getName(),
            'url' => $this->routing->generate('provider_show', ['slug' => $provider->getSlug()]),
            'type' => $provider->getMainCategory()?->getName(),
            'icon' => $provider->getIcon(),
            'city' => $provider->getCityName(),
            'cover' => $provider->getCoverPath(),
            'logo' => $provider->getLogoPath(),
            'text' => $provider->getTagline(),
            'verified' => $provider->isApproved(),
            'rating' => $this->providerReviews->summary($provider),
        ];
    }
}
