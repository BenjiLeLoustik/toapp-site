<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Payment\StripeClient;
use App\Repository\TikoPurchaseRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Paginator;
use App\Wallet\Enum\HistoryPeriod;
use App\Wallet\Purchase\Enum\PurchaseIssue;
use App\Wallet\Purchase\Enum\PurchaseStatus;
use App\Wallet\Purchase\TikoPurchaseManager;
use App\Wallet\Purchase\TikoReceipt;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/tiko-purchases', name: 'tiko_purchase_')]
#[IsGranted(AdminPermission::TikoPurchases->value)]
class TikoPurchaseController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, StripeClient $stripe, ShopPayment $payment, TikoPurchaseRepository $purchases): Response
    {
        $query = trim($request->query->getString('q'));
        $status = PurchaseStatus::tryFrom($request->query->getString('status'));
        $issue = PurchaseIssue::tryFrom($request->query->getString('issue'));
        $period = HistoryPeriod::tryFrom($request->query->getString('period'));
        $page = $this->get(Paginator::class)->paginate(
            $purchases->createSearchQuery($query, $status, $issue, $period?->since()),
            $this->pageNumber($request),
            $this->pageSize($request),
        );
        $links = [];

        foreach ($page->getItems() as $purchase) {
            if ($purchase->getPaymentId() !== null) {
                $links[$purchase->getId()] = $stripe->dashboardUrl($purchase->getPaymentId(), $purchase->isLive());
            }
        }

        return $this->renderPage('tiko_purchase/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'links' => $links,
            'query' => $query,
            'status' => $status?->value ?? '',
            'statuses' => PurchaseStatus::cases(),
            'issue' => $issue?->value ?? '',
            'issues' => PurchaseIssue::cases(),
            'period' => $period?->value ?? '',
            'periods' => HistoryPeriod::cases(),
            'summary' => $purchases->summary($payment->isLive()),
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }

    #[Route('/{reference}/receipt', name: 'receipt', methods: ['GET'], requirements: ['reference' => TikoPurchaseManager::REFERENCE_PATTERN])]
    public function receipt(string $reference, TikoPurchaseRepository $purchases, TikoReceipt $receipt): Response
    {
        return $receipt->response($purchases->findOneByReference($reference) ?? throw new NotFoundException('shop.purchase_not_found'));
    }
}
