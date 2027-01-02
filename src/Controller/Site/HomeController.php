<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Cache\SiteCache;
use App\Controller\BaseController;
use App\Entity\Category;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\WebsiteCountry;
use App\Event\Boost\BoostRanking;
use App\Event\EventPeriod;
use App\Event\Search\EventDate;
use App\Event\Search\EventSearch;
use App\Event\Search\SearchLocation;
use App\Event\Search\SearchRadius;
use App\Form\Event\EventSearchForm;
use App\Form\NewsletterSubscribeForm;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\CityRepository;
use App\Repository\EventRepository;
use App\Service\FormatContext;
use App\Website\Period\PeriodSlot;
use DateTimeImmutable;
use NeoPHP\Component\Form\FormManagerInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'home_')]
class HomeController extends BaseController
{
    private const ARTICLES_LIMIT = 3;
    private const EVENTS_LIMIT = 8;
    private const WEEKEND_LIMIT = 4;
    private const CITIES_LIMIT = 6;
    private const CATEGORIES_LIMIT = 12;

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $website = $this->website();
        $cache = $this->get(SiteCache::class);
        $periods = $this->get(EventPeriod::class);
        $slot = $periods->current();
        $repository = $this->get(EventRepository::class);
        $slotKey = $this->slotKey($slot);

        $listing = $cache->remember('home.listing.' . $slotKey, fn (): array => [
            'events' => $repository->findUpcomingIds(self::EVENTS_LIMIT + BoostRanking::LIMIT, $slot),
            'elsewhere' => $repository->findUpcomingIds(1, $periods->other()) !== [],
            'categoryCounts' => $repository->countUpcomingByCategory($slot),
            'cities' => count($repository->countUpcomingByCity($slot)),
        ], [SiteCache::TAG_EVENTS]);

        $nearby = $this->nearby($request);
        [$sponsored, $events, $weekend] = $nearby['found'] ? [$nearby['sponsored'], $nearby['events'], $nearby['weekend']] : $this->general($repository, $listing['events'], $slot, $slotKey);
        $countryCodes = array_map(static fn (WebsiteCountry $country): string => $country->getCode(), $website->countries());
        $countryCode = $website->country()?->getCode();
        $articles = $this->get(ArticleRepository::class);
        $articleIds = $cache->remember('home.articles', fn (): array => $articles->findLatestIds(self::ARTICLES_LIMIT), [SiteCache::TAG_ARTICLES]);

        return $this->renderPage('home/index.html.twig', [
            'searchForm' => $this->get(FormManagerInterface::class)->createNamed('', EventSearchForm::class, [
                'radius' => (string) ($nearby['radius'] ?? $website->searchRadius()),
                'locality' => $nearby['locality'] === null ? null : (string) $nearby['locality']->getId(),
            ]),
            'newsletterForm' => $this->createForm(NewsletterSubscribeForm::class),
            'articles' => $articles->findForCards($articleIds),
            'sponsored' => $sponsored,
            'events' => $events,
            'weekend' => $weekend,
            'nearby' => $nearby,
            'elsewhere' => $sponsored === [] && $events === [] && $listing['elsewhere'],
            'categories' => $this->categories($cache, $listing['categoryCounts']),
            'categoryCounts' => $listing['categoryCounts'],
            'stats' => [
                'events' => array_sum($listing['categoryCounts']),
                'cities' => $listing['cities'],
            ],
            'cities' => $cache->remember(
                'home.cities.' . ($countryCode ?? 'all') . '.' . $slotKey,
                fn (): array => $this->get(CityRepository::class)->findPopular($countryCode, $countryCodes, self::CITIES_LIMIT, $slot),
                [SiteCache::TAG_CITIES, SiteCache::TAG_EVENTS],
            ),
        ]);
    }

    private function nearby(Request $request): array
    {
        $user = $this->getUser();
        $user = $user instanceof User ? $user : null;
        $nearby = ['user' => $user !== null, 'locality' => null, 'country' => null, 'radius' => null, 'radii' => [], 'query' => [], 'found' => false, 'sponsored' => [], 'events' => [], 'weekend' => []];
        $search = $this->get(EventSearch::class);
        $location = $this->get(SearchLocation::class);
        $locality = $location->locality($user);
        $countryCode = $locality === null ? $location->country($user) : null;
        $country = $countryCode === null ? null : $this->website()->findCountry($countryCode);

        if ($locality === null && $country === null) {
            return $nearby;
        }

        $nearby['country'] = $country?->getName($this->get(FormatContext::class)->locale());
        $data = ['country' => $country?->getCode()];
        $nearby['query'] = $data;

        if ($locality !== null) {
            $radius = $this->get(SearchRadius::class);
            $nearby['locality'] = $locality;
            $nearby['radius'] = $radius->preferred($request->query->get('radius'));
            $nearby['radii'] = array_combine($radius->values(), array_map($radius->label(...), $radius->values()));
            $data = ['locality' => (string) $locality->getId(), 'radius' => (string) $nearby['radius']];
            $nearby['query'] = $data;
        }

        [$nearby['sponsored'], $nearby['events']] = $this->split($search->nearby($data, self::EVENTS_LIMIT + BoostRanking::LIMIT));
        $shown = $this->ids([...$nearby['sponsored'], ...$nearby['events']]);
        $weekend = array_filter(
            $search->nearby([...$data, 'date' => EventDate::Weekend->value], self::EVENTS_LIMIT + BoostRanking::LIMIT + self::WEEKEND_LIMIT),
            static fn (array $item): bool => !in_array($item['event']->getId(), $shown, true),
        );
        $nearby['weekend'] = array_slice(array_values($weekend), 0, self::WEEKEND_LIMIT);
        $nearby['found'] = $nearby['sponsored'] !== [] || $nearby['events'] !== [] || $nearby['weekend'] !== [];

        return $nearby;
    }

    private function general(EventRepository $repository, array $eventIds, ?PeriodSlot $slot, string $slotKey): array
    {
        [$sponsored, $events] = $this->split($this->pick($this->upcoming($repository->findForCards($eventIds)), $eventIds));
        [$start, $end] = EventDate::Weekend->range($this->get(FormatContext::class)->timezone());
        $weekendIds = $this->get(SiteCache::class)->remember(
            'home.weekend.' . $slotKey . '.' . $start->format('YmdHi'),
            fn (): array => $repository->findUpcomingIdsBetween($start, $end, self::EVENTS_LIMIT + BoostRanking::LIMIT + self::WEEKEND_LIMIT, $slot),
            [SiteCache::TAG_EVENTS],
        );
        $weekendIds = array_slice(array_values(array_diff($weekendIds, $this->ids([...$sponsored, ...$events]))), 0, self::WEEKEND_LIMIT);

        return [$sponsored, $events, $this->pick($this->upcoming($repository->findForCards($weekendIds)), $weekendIds)];
    }

    private function split(array $items): array
    {
        $sponsored = array_filter(array_slice($items, 0, BoostRanking::LIMIT), static fn (array $item): bool => $item['event']->isSponsored());

        return [array_values($sponsored), array_slice(array_diff_key($items, $sponsored), 0, self::EVENTS_LIMIT)];
    }

    private function ids(array $items): array
    {
        return array_map(static fn (array $item): ?int => $item['event']->getId(), $items);
    }

    private function upcoming(array $events): array
    {
        $now = new DateTimeImmutable();
        $cards = [];

        foreach ($events as $event) {
            if ($event->getEndsAt() >= $now) {
                $cards[$event->getId()] = $event;
            }
        }

        return $cards;
    }

    private function pick(array $cards, array $ids): array
    {
        return array_values(array_map(
            static fn (Event $event): array => ['event' => $event, 'distance' => null],
            array_filter(array_map(static fn (int $id): ?Event => $cards[$id] ?? null, $ids)),
        ));
    }

    private function categories(SiteCache $cache, array $counts): array
    {
        $categories = $cache->remember('categories.enabled', fn (): array => $this->get(CategoryRepository::class)->findEnabled(), [SiteCache::TAG_CATEGORIES]);

        usort($categories, static fn (Category $a, Category $b): int => ($counts[$b->getId()] ?? 0) <=> ($counts[$a->getId()] ?? 0));

        return array_slice($categories, 0, self::CATEGORIES_LIMIT);
    }

    private function slotKey(?PeriodSlot $slot): string
    {
        if ($slot === null) {
            return 'all';
        }

        return md5($slot->getRange()->getStart() . '-' . $slot->getRange()->getEnd() . '-' . $slot->getTimezone());
    }
}
