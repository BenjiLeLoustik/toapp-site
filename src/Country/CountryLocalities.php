<?php

declare(strict_types=1);

namespace App\Country;

use App\Country\Enum\LocalityStatus;
use App\Entity\City;
use App\Entity\Locality;
use App\Entity\WebsiteCountry;
use App\Repository\CityRepository;
use App\Repository\LocalityRepository;
use App\Shared\Pagination\Page;
use App\Shared\Pagination\Paginator;

class CountryLocalities
{
    public function __construct(
        private LocalityRepository $localities,
        private CityRepository $cities,
    ) {
    }

    public function paginate(WebsiteCountry $country, string $query, ?LocalityStatus $status, int $number, int $perPage = Paginator::PER_PAGE): Page
    {
        $code = $country->getCode();
        $created = $status === null ? [] : $this->createdIds($code);

        if ($status === LocalityStatus::Created && $created === []) {
            return new Page([], 1, 1, 0, $perPage);
        }

        $filter = [
            'countryCode' => $code,
            'query' => $query,
            'only' => $status === LocalityStatus::Created ? $created : [],
            'except' => $status === LocalityStatus::Missing ? $created : [],
        ];
        $total = $this->localities->countGroups(...$filter);
        $count = max(1, (int) ceil($total / $perPage));
        $number = min(max(1, $number), $count);
        $groups = $this->localities->findGroups(
            ...$filter,
            limit: $perPage,
            offset: ($number - 1) * $perPage,
        );
        $cities = $this->cities->matchLocalities(array_column($groups, 'locality'), $code);

        return new Page(
            array_map(static fn (array $group): array => [
                ...$group,
                'city' => $cities[$group['locality']->getId()] ?? null,
            ], $groups),
            $number,
            $count,
            $total,
            $perPage,
        );
    }

    private function createdIds(string $countryCode): array
    {
        $names = array_map(
            static fn (City $city): string => Locality::normalize($city->getName()),
            $this->cities->findBy(['countryCode' => $countryCode]),
        );

        if ($names === []) {
            return [];
        }

        $localities = $this->localities->findBy([
            'countryCode' => $countryCode,
            'search' => array_values(array_unique($names)),
        ]);

        return array_keys($this->cities->matchLocalities($localities, $countryCode));
    }
}
