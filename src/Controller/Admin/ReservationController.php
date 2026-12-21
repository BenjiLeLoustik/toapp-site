<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Entity\EventReservation;
use App\Event\Enum\EventReservationStatus;
use App\Export\AdminExport;
use App\Repository\EventReservationRepository;
use App\Reservation\ReservationManager;
use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/reservations', name: 'reservation_')]
#[IsGranted(AdminPermission::Reservations->value)]
class ReservationController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $status = EventReservationStatus::tryFrom($request->query->getString('status'));
        $page = $this->get(Paginator::class)->paginate(
            $this->repository()->createSearchQuery($query, $status),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('reservation/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => EventReservationStatus::cases(),
        ]);
    }

    #[Route('/export', name: 'export', methods: ['POST'])]
    public function exportList(Request $request): Response
    {
        return $this->download($request, fn (): Response => $this->get(AdminExport::class)->reservations(
            trim($request->request->getString('q')),
            EventReservationStatus::tryFrom($request->request->getString('status')),
        ), 'admin_reservation_index');
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $reservation = $this->reservation($id);

        return $this->renderPage('reservation/show.html.twig', [
            'reservation' => $reservation,
            'event' => $reservation->getEvent(),
            'cancellable' => $this->get(ReservationManager::class)->isActive($reservation),
        ]);
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function cancel(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'reservation.cancelled',
            fn () => $this->get(ReservationManager::class)->cancelByTeam($this->reservation($id)),
            'admin_reservation_show',
            ['id' => $id],
        );
    }

    private function reservation(int $id): EventReservation
    {
        return $this->repository()->find($id) ?? throw new NotFoundException('reservation.not_found');
    }

    private function repository(): EventReservationRepository
    {
        return $this->get(EventReservationRepository::class);
    }
}
