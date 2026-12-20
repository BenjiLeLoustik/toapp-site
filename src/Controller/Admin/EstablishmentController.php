<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Establishment\EstablishmentManager;
use App\Establishment\EstablishmentProofStorage;
use App\Establishment\Enum\EstablishmentStatus;
use App\Repository\EstablishmentRepository;
use App\Repository\EventRepository;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\BinaryFileResponse;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/establishments', name: 'establishment_')]
#[IsGranted(AdminPermission::Establishments->value)]
class EstablishmentController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $status = EstablishmentStatus::tryFrom($request->query->getString('status'));
        $page = $this->get(Paginator::class)->paginate(
            $this->get(EstablishmentRepository::class)->createSearchQuery($query, $status),
            $this->pageNumber($request),
        );

        return $this->renderPage('establishment/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => EstablishmentStatus::cases(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $establishment = $this->establishments()->find($id);
        $proof = $establishment->getProofPath();

        return $this->renderPage('establishment/show.html.twig', [
            'establishment' => $establishment,
            'events' => $this->get(EventRepository::class)->countByEstablishment($establishment),
            'proofImage' => $proof !== null && !str_ends_with($proof, '.pdf'),
            'proofAvailable' => $this->get(EstablishmentProofStorage::class)->path($proof) !== null,
        ]);
    }

    #[Route('/{id}/proof', name: 'proof', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function proof(int $id): Response
    {
        $establishment = $this->establishments()->find($id);
        $path = $this->establishments()->proofPath($establishment);

        return new BinaryFileResponse(
            $path,
            200,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
            BinaryFileResponse::DISPOSITION_INLINE,
            $establishment->getProofName() ?? basename($path),
        );
    }

    #[Route('/{id}/approve', name: 'approve', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function approve(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'establishment.approved',
            fn () => $this->establishments()->approve($this->establishments()->find($id), $this->getUser()),
            'admin_establishment_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/reject', name: 'reject', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function reject(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'establishment.rejected',
            fn () => $this->establishments()->reject($this->establishments()->find($id), $this->getUser(), $request->request->getString('note')),
            'admin_establishment_show',
            ['id' => $id],
        );
    }

    #[Route('/{id}/suspend', name: 'suspend', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function suspend(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'establishment.suspended',
            fn () => $this->establishments()->suspend($this->establishments()->find($id), $this->getUser(), $request->request->getString('note')),
            'admin_establishment_show',
            ['id' => $id],
        );
    }

    private function establishments(): EstablishmentManager
    {
        return $this->get(EstablishmentManager::class);
    }
}
