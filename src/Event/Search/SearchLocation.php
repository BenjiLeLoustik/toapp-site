<?php

declare(strict_types=1);

namespace App\Event\Search;

use App\Entity\Locality;
use App\Entity\User;
use App\User\UserLocation;
use App\Website\WebsiteContext;
use NeoPHP\Component\Cookie\CookieManagerInterface;

class SearchLocation
{
    public const COOKIE = 'search_locality';

    private const LIFETIME = 31536000;

    private array $users = [];

    public function __construct(
        private CookieManagerInterface $cookies,
        private UserLocation $location,
        private WebsiteContext $website,
    ) {
    }

    public function locality(?User $user): ?Locality
    {
        return $this->location->find($this->user($user)['locality'] ?? null)
            ?? $this->location->find($this->cookies->get(self::COOKIE));
    }

    public function country(?User $user): ?string
    {
        $country = $this->user($user)['countryCode'] ?? null;

        return $country !== null && $this->website->findCountry($country) !== null ? $country : null;
    }

    public function remember(mixed $locality): void
    {
        if ($locality === null || $locality === '') {
            $this->cookies->remove(self::COOKIE);

            return;
        }

        $found = $this->location->find($locality);

        if ($found !== null) {
            $this->cookies->set(self::COOKIE, (string) $found->getId(), ['lifetime' => self::LIFETIME]);
        }
    }

    private function user(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return $this->users[spl_object_id($user)] ??= $this->location->data($user);
    }
}
