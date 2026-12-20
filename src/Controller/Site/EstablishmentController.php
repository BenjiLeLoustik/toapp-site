<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Access\Enum\AdminPermission;
use App\Controller\BaseController;
use App\Establishment\EstablishmentManager;
use App\Establishment\EstablishmentSchedule;
use App\Repository\EventRepository;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

class EstablishmentController extends BaseController
{
    private const UPCOMING_LIMIT = 6;

    private const PAST_LIMIT = 4;

    #[Route('/places/{slug}', name: 'establishment_show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(string $slug): Response
    {
        $user = $this->getUser();
        $establishment = $this->get(EstablishmentManager::class)->findVisible($slug, $user, $this->isGranted(AdminPermission::Establishments->value));
        $schedule = $this->get(EstablishmentSchedule::class);
        $events = $this->get(EventRepository::class);

        return $this->renderPage('establishment/show.html.twig', [
            'establishment' => $establishment,
            'own' => $establishment->isOwnedBy($user),
            'week' => $schedule->week($establishment),
            'opening' => $schedule->status($establishment),
            'menu' => $this->get(EstablishmentManager::class)->menu($establishment),
            'upcoming' => $events->findUpcomingByEstablishment($establishment, self::UPCOMING_LIMIT),
            'past' => $events->findHeldByEstablishment($establishment, self::PAST_LIMIT),
        ]);
    }
}
