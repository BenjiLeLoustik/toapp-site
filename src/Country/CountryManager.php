<?php

declare(strict_types=1);

namespace App\Country;

use App\Entity\WebsiteCountry;
use App\Geo\GeoNamesImporter;
use App\Helper\GeoHelper;
use App\Repository\CityRepository;
use App\Repository\WebsiteCountryRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use Closure;
use Collator;
use DateTimeZone;

class CountryManager
{
    private const IMPORT_TIMEOUT = 600;

    public function __construct(
        private WebsiteCountryRepository $countries,
        private CityRepository $cities,
        private GeoNamesImporter $importer,
        private FormatContext $format,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): WebsiteCountry
    {
        return $this->countries->find($id) ?? throw new NotFoundException('country.not_found');
    }

    public function available(): array
    {
        return $this->names(array_map(static fn (WebsiteCountry $country): string => $country->getCode(), $this->countries->findAll()));
    }

    public function names(array $except = []): array
    {
        $locale = $this->format->locale();
        $codes = [];

        foreach (range('A', 'Z') as $first) {
            foreach (range('A', 'Z') as $second) {
                $code = $first . $second;

                if (!in_array($code, $except, true) && DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $code) !== []) {
                    $codes[GeoHelper::countryName($code, $locale)] = $code;
                }
            }
        }

        $collator = new Collator($locale);
        uksort($codes, static fn (string $a, string $b): int => $collator->compare($a, $b));

        return $codes;
    }

    public function create(array $data): WebsiteCountry
    {
        $country = (new WebsiteCountry())->setCode((string) $data['code']);

        if ($this->countries->findOneBy(['code' => $country->getCode()]) !== null) {
            throw new BadRequestException('country.already_added');
        }

        $country->setPosition($this->sorter->next($this->countries));
        $this->apply($country, $data);

        return $country;
    }

    public function data(WebsiteCountry $country): array
    {
        return [
            'enabled' => $country->isEnabled(),
        ];
    }

    public function update(WebsiteCountry $country, array $data): void
    {
        if (!$data['enabled']) {
            $this->assertNotLast($country);
        }

        $this->apply($country, $data);
    }

    public function import(WebsiteCountry $country, ?Closure $progress = null): int
    {
        set_time_limit(self::IMPORT_TIMEOUT);

        return $this->importer->import($country->getCode(), $progress);
    }

    public function delete(WebsiteCountry $country): void
    {
        $this->assertNotLast($country);

        if ($this->cities->count(['countryCode' => $country->getCode()]) > 0) {
            throw new BadRequestException('country.in_use');
        }

        $this->countries->delete($country, true);
    }

    private function apply(WebsiteCountry $country, array $data): void
    {
        $this->countries->save(
            $country
                ->setEnabled((bool) $data['enabled']),
            true,
        );
    }

    private function assertNotLast(WebsiteCountry $country): void
    {
        $others = array_filter(
            $this->countries->findEnabled(),
            static fn (WebsiteCountry $other): bool => $other->getId() !== $country->getId(),
        );

        if ($others === []) {
            throw new BadRequestException('country.last');
        }
    }
}
