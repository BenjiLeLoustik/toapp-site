<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Repository\ProductCategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\ProductVariantRepository;
use App\Repository\ShippingZoneRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Paginator;
use App\Store\Enum\ProductSort;
use App\Store\Enum\ProductType;
use App\Store\ProductManager;
use App\Store\StoreSettings;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

class StoreController extends BaseController
{
    public const CSRF_ID = 'store';

    #[Route('/shop', name: 'store_index', methods: ['GET'])]
    public function index(Request $request, StoreSettings $settings, ProductRepository $products, ProductCategoryRepository $categories, ProductVariantRepository $variants): Response
    {
        if (!$settings->isVisible()) {
            return $this->renderPage('store/closed.html.twig');
        }

        $query = trim($request->query->getString('q'));
        $type = ProductType::tryFrom($request->query->getString('type'));
        $sort = ProductSort::tryFrom($request->query->getString('sort')) ?? ProductSort::Featured;
        $category = (int) $request->query->getString('category') ?: null;
        $size = $request->query->getString('size');

        return $this->renderPage('store/index.html.twig', [
            'open' => $settings->isOpen(),
            'page' => $this->get(Paginator::class)->paginate(
                $products->createCatalogQuery($query, $type, $category, $size === '' ? null : $size, $sort),
                (int) $request->query->getString('page', '1'),
                Paginator::size($request),
            ),
            'query' => $query,
            'type' => $type?->value ?? '',
            'types' => ProductType::cases(),
            'sort' => $sort->value,
            'sorts' => ProductSort::cases(),
            'category' => $category === null ? '' : (string) $category,
            'categories' => $categories->findUsed(),
            'size' => $size,
            'sizes' => $variants->sizes(),
        ]);
    }

    #[Route('/shop/{slug}', name: 'store_show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(string $slug, StoreSettings $settings, ProductManager $products): Response
    {
        $this->assertVisible($settings);

        return $this->renderPage('store/show.html.twig', [
            'open' => $settings->isOpen(),
            'product' => $products->findVisible($slug, $settings->isTeam()),
            'csrfId' => self::CSRF_ID,
        ]);
    }

    #[Route('/delivery', name: 'store_delivery', methods: ['GET'])]
    public function delivery(StoreSettings $settings, ShippingZoneRepository $zones): Response
    {
        $this->assertVisible($settings);

        return $this->renderPage('store/delivery.html.twig', [
            'zones' => $zones->findEnabled(),
        ]);
    }

    private function assertVisible(StoreSettings $settings): void
    {
        if (!$settings->isVisible()) {
            throw new NotFoundException('store.closed');
        }
    }
}
