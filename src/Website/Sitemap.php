<?php

declare(strict_types=1);

namespace App\Website;

use App\Entity\WebsiteCountry;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\CityRepository;
use App\Repository\EventRepository;
use DateTimeImmutable;
use NeoPHP\Component\Routing\RoutingManagerInterface;

class Sitemap
{
    private const ROUTES = ['home_index', 'event_index', 'category_index', 'city_index', 'blog_index', 'contact_index'];

    private const EVENTS_LIMIT = 20000;

    private const ARTICLES_LIMIT = 5000;

    public function __construct(
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
        private EventRepository $events,
        private CategoryRepository $categories,
        private CityRepository $cities,
        private ArticleRepository $articles,
    ) {
    }

    public function entries(): array
    {
        $entries = [];

        foreach (self::ROUTES as $route) {
            $entries[] = $this->entry($route);
        }

        foreach ($this->website->pages() as $page) {
            $entries[] = $this->entry('page_show', ['type' => $page->getType()->value]);
        }

        foreach ($this->categories->findEnabled() as $category) {
            $entries[] = $this->entry('category_show', ['slug' => $category->translate()->getSlug()]);
        }

        $countries = array_map(static fn (WebsiteCountry $country): string => $country->getCode(), $this->website->countries());

        foreach ($this->cities->findPopular($this->website->country()?->getCode(), $countries) as $city) {
            $entries[] = $this->entry('city_show', ['country' => strtolower($city->getCountryCode()), 'slug' => $city->getSlug()]);
        }

        foreach ($this->articles->findPublished(null, self::ARTICLES_LIMIT, 0) as $article) {
            $entries[] = $this->entry('blog_show', ['slug' => $article->translate()->getSlug()], $article->getUpdatedAt() ?? $article->getPublishedAt());
        }

        foreach ($this->events->findPublicSlugs(self::EVENTS_LIMIT) as $row) {
            $entries[] = $this->entry('event_show', ['slug' => $row['slug']], new DateTimeImmutable((string) ($row['updatedAt'] ?? $row['createdAt'])));
        }

        return $entries;
    }

    private function entry(string $route, array $parameters = [], ?DateTimeImmutable $date = null): array
    {
        return [
            'url' => $this->routing->generate($route, $parameters, true),
            'date' => $date?->format('Y-m-d'),
        ];
    }
}
