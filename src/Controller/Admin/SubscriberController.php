<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Export\AdminExport;
use App\Newsletter\SubscriptionManager;
use App\Repository\NewsletterSubscriberRepository;
use App\Shared\Pagination\Paginator;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/subscribers', name: 'subscriber_')]
#[IsGranted(AdminPermission::Subscribers->value)]
class SubscriberController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim($request->query->getString('q'));
        $filter = $request->query->getString('filter');
        $page = $this->get(Paginator::class)->paginate(
            $this->get(NewsletterSubscriberRepository::class)->createSearchQuery($query, $filter),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('subscriber/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'filter' => $filter,
        ]);
    }

    #[Route('/export', name: 'export', methods: ['POST'])]
    public function exportList(Request $request): Response
    {
        return $this->download($request, fn (): Response => $this->get(AdminExport::class)->subscribers(
            trim($request->request->getString('q')),
            $request->request->getString('filter'),
        ), 'admin_subscriber_index');
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        $subscriptions = $this->get(SubscriptionManager::class);

        return $this->perform(
            $request,
            'subscriber.deleted',
            fn () => $subscriptions->delete($subscriptions->get($id)),
            'admin_subscriber_index',
        );
    }
}
