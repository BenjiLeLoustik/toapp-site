<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Entity\StoreOrder;
use App\Repository\StoreOrderRepository;
use App\Shared\Pagination\Paginator;
use App\Store\Enum\StoreOrderStatus;
use App\Store\StoreOrderManager;
use App\Wallet\Enum\HistoryPeriod;
use Closure;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/store-orders', name: 'store_order_')]
#[IsGranted(AdminPermission::StoreOrders->value)]
class StoreOrderController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, StoreOrderRepository $orders): Response
    {
        $query = trim($request->query->getString('q'));
        $status = StoreOrderStatus::tryFrom($request->query->getString('status'));
        $period = HistoryPeriod::tryFrom($request->query->getString('period'));
        $page = $this->get(Paginator::class)->paginate(
            $orders->createSearchQuery($query, $status, $period?->since()),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('store_order/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => StoreOrderStatus::cases(),
            'period' => $period?->value ?? '',
            'periods' => HistoryPeriod::cases(),
            'summary' => $orders->summary(),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function show(int $id): Response
    {
        return $this->renderPage('store_order/show.html.twig', [
            'order' => $this->orders()->find($id),
        ]);
    }

    #[Route('/{id}/prepare', name: 'prepare', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function prepare(Request $request, int $id): Response
    {
        return $this->change($request, $id, 'store_order.prepared', fn (StoreOrder $order) => $this->orders()->prepare($order));
    }

    #[Route('/{id}/ship', name: 'ship', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function ship(Request $request, int $id): Response
    {
        return $this->change($request, $id, 'store_order.shipped', fn (StoreOrder $order) => $this->orders()->ship(
            $order,
            $request->request->getString('carrier'),
            $request->request->getString('number'),
            $request->request->getString('url'),
        ));
    }

    #[Route('/{id}/content', name: 'content', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function content(Request $request, int $id): Response
    {
        return $this->change($request, $id, 'store_order.content_sent', fn (StoreOrder $order) => $this->orders()->sendContent($order, $request->request->getString('content')));
    }

    #[Route('/{id}/deliver', name: 'deliver', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function deliver(Request $request, int $id): Response
    {
        return $this->change($request, $id, 'store_order.delivered', fn (StoreOrder $order) => $this->orders()->deliver($order));
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function cancel(Request $request, int $id): Response
    {
        return $this->change($request, $id, 'store_order.cancelled', fn (StoreOrder $order) => $this->orders()->cancel(
            $order,
            $request->request->getString('note'),
            $request->request->getString('restock') === '1',
        ));
    }

    private function change(Request $request, int $id, string $message, Closure $action): Response
    {
        return $this->perform($request, $message, fn () => $action($this->orders()->find($id)), 'admin_store_order_show', ['id' => $id]);
    }

    private function orders(): StoreOrderManager
    {
        return $this->get(StoreOrderManager::class);
    }
}
