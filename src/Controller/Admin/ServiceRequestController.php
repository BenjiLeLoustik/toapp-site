<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Provider\ProviderAvailability;
use App\Provider\Request\Enum\ServiceRequestStatus;
use App\Provider\Request\ServiceRequestManager;
use App\Repository\ProviderCategoryRepository;
use App\Repository\ServiceRequestRepository;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/service-requests', name: 'service_request_')]
#[IsGranted(AdminPermission::ServiceRequests->value)]
class ServiceRequestController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $status = ServiceRequestStatus::tryFrom($request->query->getString('status'));
        $category = $request->query->getInt('category') ?: null;
        $page = $this->get(Paginator::class)->paginate(
            $this->get(ServiceRequestRepository::class)->createSearchQuery($query, $status, $category),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('service_request/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => ServiceRequestStatus::cases(),
            'category' => $category === null ? '' : (string) $category,
            'categories' => $this->get(ProviderCategoryRepository::class)->findAllForAdmin(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        $serviceRequest = $this->requests()->find($id);
        $provider = $serviceRequest->getProvider();
        $event = $serviceRequest->getEvent();

        return $this->renderPage('service_request/show.html.twig', [
            'request' => $serviceRequest,
            'distance' => $provider === null || $event === null ? null : $this->get(ProviderAvailability::class)->distance($provider, $event),
        ]);
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function cancel(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'service_request.cancelled',
            fn () => $this->requests()->cancelByTeam($this->requests()->find($id), $this->getUser(), $request->request->getString('note')),
            'admin_service_request_show',
            ['id' => $id],
        );
    }

    private function requests(): ServiceRequestManager
    {
        return $this->get(ServiceRequestManager::class);
    }
}
