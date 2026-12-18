<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Event\EventPeriod;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'category_')]
class CategoryController extends BaseController
{
    #[Route('/categories', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('category/index.html.twig', [
            'categories' => $this->categories()->findEnabled(),
            'eventCounts' => $this->get(EventRepository::class)->countUpcomingByCategory($this->get(EventPeriod::class)->current()),
        ]);
    }

    #[Route('/categories/{slug}', name: 'show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(string $slug): Response
    {
        $category = $this->categories()->findOneEnabledBySlug($slug, $this->currentLocale())
            ?? throw new NotFoundException('category.not_found');

        $currentSlug = $category->translate()->getSlug();

        if ($currentSlug !== $slug) {
            return $this->redirectToRoute('category_show', ['slug' => $currentSlug]);
        }

        $period = $this->get(EventPeriod::class);
        $repository = $this->get(EventRepository::class);
        $events = $repository->findUpcomingByCategory($category, $period->current());

        return $this->renderPage('category/show.html.twig', [
            'category' => $category,
            'events' => $events,
            'elsewhere' => $events === [] && $repository->findUpcomingByCategory($category, $period->other()) !== [],
        ]);
    }

    private function currentLocale(): ?string
    {
        return ($this->website()->locale() ?? $this->website()->defaultLocale())?->getCode();
    }

    private function categories(): CategoryRepository
    {
        return $this->get(CategoryRepository::class);
    }
}