<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\City;
use App\Entity\WebsiteCountry;
use App\Event\EventPeriod;
use App\Repository\CityRepository;
use App\Repository\EventRepository;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'city_')]
class CityController extends BaseController
{
    private const COUNTRY_PATTERN = '[a-z]{2}';

    #[Route('/cities', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $website = $this->website();

        $period = $this->get(EventPeriod::class);
        $repository = $this->get(CityRepository::class);
        $country = $website->country()?->getCode();
        $enabledCodes = array_map(static fn (WebsiteCountry $country): string => $country->getCode(), $website->countries());
        $cities = $repository->findPopular($country, $enabledCodes, null, $period->current());

        $countryCodes = array_map(static fn (City $city): string => $city->getCountryCode(), $cities);

        return $this->renderPage('city/index.html.twig', [
            'cities' => $cities,
            'elsewhere' => $cities === [] && $repository->findPopular($country, $enabledCodes, 1, $period->other()) !== [],
            'countries' => array_values(array_filter(
                $website->countries(),
                static fn (WebsiteCountry $country): bool => in_array($country->getCode(), $countryCodes, true)
            )),
            'eventCounts' => $this->get(EventRepository::class)->countUpcomingByCity($period->current()),
        ]);
    }

    #[Route('/cities/{country}/{slug}', name: 'show', methods: ['GET'], requirements: ['country' => self::COUNTRY_PATTERN, 'slug' => self::SLUG_PATTERN])]
    public function show(string $country, string $slug): Response
    {
        $websiteCountry = $this->website()->findCountry($country)
            ?? throw new NotFoundException('city.not_found');

        $city = $this->get(CityRepository::class)->findOneBySlug($slug, $websiteCountry->getCode())
            ?? throw new NotFoundException('city.not_found');

        $period = $this->get(EventPeriod::class);
        $repository = $this->get(EventRepository::class);
        $events = $repository->findUpcomingByCity($city, $period->current());

        return $this->renderPage('city/show.html.twig', [
            'city' => $city,
            'events' => $events,
            'elsewhere' => $events === [] && $repository->findUpcomingByCity($city, $period->other()) !== [],
        ]);
    }
}
