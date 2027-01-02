<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Discover\Discovery;
use App\Discover\EventPins;
use App\Entity\User;
use App\Event\Search\EventSearch;
use App\Event\Search\SearchLocation;
use App\Event\Search\SearchRadius;
use App\Form\Event\EventSearchForm;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Form\FormManagerInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Component\View\ViewManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

#[Route('/discover', name: 'discover_')]
class DiscoverController extends BaseController
{
    private const FILTERS = ['q', 'locality', 'radius', 'date', 'category', 'price'];

    private const SPOT_LIMIT = 30;

    private const ZOOMS = [1, 19];

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $form = $this->form($request);
        $data = $this->data($form);
        $filters = $this->filters($data);

        return $this->renderPage('discover/index.html.twig', [
            'form' => $form,
            'result' => $this->get(Discovery::class)->results($data, (int) $request->query->getString('page', '1')),
            'bounds' => $this->get(Discovery::class)->bounds($data),
            'filters' => $filters,
            'locality' => $this->get(EventSearch::class)->locality($data['locality'] ?? null),
        ]);
    }

    #[Route('/results', name: 'results', methods: ['GET'])]
    public function results(Request $request): Response
    {
        $data = $this->data($this->form($request));
        $result = $this->get(Discovery::class)->results($data, (int) $request->query->getString('page', '1'), $this->box($request));
        $view = $this->get(ViewManagerInterface::class);

        return $this->json([
            'html' => $view->render('site/pages/discover/_results.html.twig', ['result' => $result]),
            'count' => $this->get(TranslationManagerInterface::class)->translate('event.search.count', ['count' => $result->getTotal()]),
            'page' => $result->getNumber(),
            'more' => $result->getNumber() < $result->getCount(),
            'bounds' => $this->get(Discovery::class)->bounds($data),
        ]);
    }

    #[Route('/pins', name: 'pins', methods: ['GET'])]
    public function pins(Request $request): Response
    {
        $box = $this->box($request);
        $zoom = max(self::ZOOMS[0], min(self::ZOOMS[1], (int) $request->query->getString('zoom', '5')));

        return $this->json([
            'pins' => $box === null ? [] : $this->get(EventPins::class)->find($this->data($this->form($request)), $box, $zoom),
        ]);
    }

    #[Route('/spot', name: 'spot', methods: ['GET'])]
    public function spot(Request $request): Response
    {
        $box = $this->box($request);
        $spot = $box === null
            ? ['items' => [], 'total' => 0]
            : $this->get(Discovery::class)->spot($this->data($this->form($request)), EventPins::widen($box), self::SPOT_LIMIT);

        return $this->json([
            'html' => $this->get(ViewManagerInterface::class)->render('site/pages/discover/_spot.html.twig', $spot),
        ]);
    }

    private function form(Request $request): FormInterface
    {
        $query = $request->query;
        $location = $this->get(SearchLocation::class);
        $user = $this->getUser();

        if ($query->has('locality')) {
            $location->remember($query->get('locality'));
        }

        $locality = $query->has('locality') ? null : $location->locality($user instanceof User ? $user : null);
        $defaults = [
            'radius' => (string) $this->get(SearchRadius::class)->preferred($query->get('radius')),
            'locality' => $locality === null ? null : (string) $locality->getId(),
        ];
        $form = $this->get(FormManagerInterface::class)->createNamed('', EventSearchForm::class, $defaults);
        $form->submit([...$defaults, ...array_intersect_key($query->all(), array_flip(self::FILTERS))]);

        return $form;
    }

    private function data(FormInterface $form): array
    {
        return $form->isValid() ? array_intersect_key($form->getData(), array_flip(self::FILTERS)) : [];
    }

    private function filters(array $data): array
    {
        $filters = array_filter($data, static fn (mixed $value): bool => $value !== null && $value !== '');

        if (!isset($filters['locality'])) {
            unset($filters['radius']);
        }

        return $filters;
    }

    private function box(Request $request): ?array
    {
        $values = explode(',', $request->query->getString('box'));

        if (count($values) !== 4 || array_filter($values, 'is_numeric') !== $values) {
            return null;
        }

        [$south, $west, $north, $east] = array_map('floatval', $values);

        return [
            'minLatitude' => min($south, $north),
            'maxLatitude' => max($south, $north),
            'minLongitude' => min($west, $east),
            'maxLongitude' => max($west, $east),
        ];
    }
}
