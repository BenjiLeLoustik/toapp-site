<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Repository\StoreOrderRepository;
use App\Shared\Exception\AppException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Pagination\Paginator;
use App\Shared\Translation\ExceptionTranslator;
use App\Store\Enum\StoreOrderStatus;
use App\Store\StoreOrderManager;
use App\Wallet\Enum\HistoryPeriod;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED')]
class StoreOrderController extends BaseController
{
    #[Route('/orders', name: 'store_orders', methods: ['GET'])]
    public function index(Request $request, StoreOrderRepository $orders): Response
    {
        $query = trim($request->query->getString('q'));
        $status = StoreOrderStatus::tryFrom($request->query->getString('status'));
        $period = HistoryPeriod::tryFrom($request->query->getString('period'));

        return $this->renderPage('store/orders.html.twig', [
            'page' => $this->get(Paginator::class)->paginate(
                $orders->createSearchQuery($query, $status, $period?->since(), $this->getUser()),
                (int) $request->query->getString('page', '1'),
                Paginator::size($request),
            ),
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => StoreOrderStatus::cases(),
            'period' => $period?->value ?? '',
            'periods' => HistoryPeriod::cases(),
        ]);
    }

    #[Route('/orders/{reference}', name: 'store_order', methods: ['GET'], requirements: ['reference' => StoreOrderManager::REFERENCE_PATTERN])]
    public function show(string $reference, StoreOrderManager $orders): Response
    {
        return $this->renderPage('store/order.html.twig', [
            'order' => $orders->findForUser($this->getUser(), $reference),
            'csrfId' => StoreController::CSRF_ID,
        ]);
    }

    #[Route('/orders/{reference}/cancel', name: 'store_order_cancel', methods: ['POST'], requirements: ['reference' => StoreOrderManager::REFERENCE_PATTERN])]
    public function cancel(Request $request, string $reference, StoreOrderManager $orders): Response
    {
        try {
            if (!$this->isCsrfTokenValid(StoreController::CSRF_ID, $request->request->getString('_token'))) {
                throw new BadRequestException('error.generic');
            }

            $orders->cancelOwn($orders->findForUser($this->getUser(), $reference));
            $this->addFlash('success', 'store.order.cancelled');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->get(ExceptionTranslator::class)->translate($exception));
        }

        return $this->redirectToRoute('store_order', ['reference' => $reference]);
    }
}
