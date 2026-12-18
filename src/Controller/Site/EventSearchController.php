<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\User;
use App\Event\Search\EventSearch;
use App\Event\Search\SearchLocation;
use App\Event\Search\SearchRadius;
use App\Form\Event\EventSearchForm;
use NeoPHP\Component\Form\FormManagerInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'event_')]
class EventSearchController extends BaseController
{
    #[Route('/events', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = $this->get(EventSearch::class);
        $location = $this->get(SearchLocation::class);
        $user = $this->getUser();
        $user = $user instanceof User ? $user : null;
        $query = $request->query;
        $explicit = $query->has('locality') || $query->has('country');

        if ($query->has('locality')) {
            $location->remember($query->get('locality'));
        }

        $locality = $location->locality($user);
        $country = $location->country($user);
        $defaults = [
            'radius' => (string) $this->get(SearchRadius::class)->preferred($query->get('radius')),
            'locality' => $explicit || $locality === null ? null : (string) $locality->getId(),
            'country' => $explicit || $locality !== null ? null : $country,
        ];
        $form = $this->get(FormManagerInterface::class)->createNamed('', EventSearchForm::class, $defaults);
        $form->submit([...$defaults, ...$query->all()]);

        $data = $form->isValid() ? $form->getData() : $defaults;
        $result = $search->search($data, (int) $query->getString('page', '1'));
        $filters = array_filter(
            array_intersect_key($data, array_flip(['q', 'locality', 'country', 'radius', 'date', 'category', 'price'])),
            static fn (mixed $value): bool => $value !== null && $value !== '',
        );

        if (isset($filters['locality'])) {
            unset($filters['country']);
        } else {
            unset($filters['radius']);
        }

        $everywhere = $locality === null && $country === null ? [] : ['locality' => '', 'country' => ''];

        return $this->renderPage('event/index.html.twig', [
            'form' => $form,
            'result' => $result,
            'filters' => $filters,
            'links' => [...$everywhere, ...$filters],
            'everywhere' => $everywhere,
            'locality' => $search->locality($data['locality'] ?? null),
            'elsewhere' => $result->getTotal() === 0 && $search->existsElsewhere($data),
        ]);
    }
}
