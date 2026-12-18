<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\WebsiteCountry;
use App\Helper\GeoHelper;
use App\Repository\LocalityRepository;
use App\Service\FormatContext;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'locality_')]
class LocalityController extends BaseController
{
    private const LIMIT = 30;

    private const QUERY_MAX_LENGTH = 100;

    #[Route('/localities', name: 'search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $website = $this->website();
        $locale = $this->get(FormatContext::class)->locale();

        $selected = $website->findCountry($request->query->getString('country'));
        $countries = $selected === null ? $website->countries() : [$selected];

        $localities = $this->get(LocalityRepository::class)->search(
            mb_substr($request->query->getString('q'), 0, self::QUERY_MAX_LENGTH),
            array_map(static fn (WebsiteCountry $country): string => $country->getCode(), $countries),
            $website->country()?->getCode(),
            self::LIMIT,
        );

        return $this->json([
            'results' => array_map(static fn (array $result): array => [
                'value' => (string) $result['locality']->getId(),
                'name' => $result['locality']->getName(),
                'label' => $result['postalCode'] === null
                    ? $result['locality']->getName()
                    : $result['locality']->getLabel(),
                'hint' => implode(', ', array_filter([
                    $result['locality']->getArea(),
                    GeoHelper::countryName($result['locality']->getCountryCode(), $locale),
                ])),
                'postalCode' => $result['postalCode'],
            ], $localities),
        ]);
    }
}