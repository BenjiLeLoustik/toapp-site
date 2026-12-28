<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Repository\EventBoostRepository;
use App\Shared\Pagination\Paginator;
use App\Wallet\Shop\ShopSettingsManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/boosts', name: 'boost_')]
#[IsGranted(AdminPermission::Boosts->value)]
class BoostController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, EventBoostRepository $boosts, ShopSettingsManager $settings): Response
    {
        $query = trim($request->query->getString('q'));
        $page = $this->get(Paginator::class)->paginate(
            $boosts->createSearchQuery($query),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('boost/index.html.twig', [
            'rows' => $page->getItems(),
            'page' => $page,
            'query' => $query,
            'summary' => $boosts->summary(),
            'open' => $settings->get()->isBoostsOpen(),
        ]);
    }
}
