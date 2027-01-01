<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Entity\StoreCoupon;
use App\Form\Admin\Store\StoreCouponForm;
use App\Repository\StoreCouponRepository;
use App\Shared\Pagination\Paginator;
use App\Store\Coupon\Enum\StoreCouponState;
use App\Store\Coupon\Enum\StoreCouponType;
use App\Store\Coupon\StoreCouponManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/store-coupons', name: 'store_coupon_')]
#[IsGranted(AdminPermission::StoreCoupons->value)]
class StoreCouponController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, StoreCouponRepository $coupons): Response
    {
        $query = trim($request->query->getString('q'));
        $type = StoreCouponType::tryFrom($request->query->getString('type'));
        $state = StoreCouponState::tryFrom($request->query->getString('state'));
        $page = $this->get(Paginator::class)->paginate(
            $coupons->createSearchQuery($query, $type, $state),
            $this->pageNumber($request),
            $this->pageSize($request),
        );

        return $this->renderPage('store_coupon/index.html.twig', [
            'rows' => $this->coupons()->overview([...$page->getItems()]),
            'page' => $page,
            'query' => $query,
            'type' => $type?->value ?? '',
            'types' => StoreCouponType::cases(),
            'state' => $state?->value ?? '',
            'states' => StoreCouponState::cases(),
            'targets' => $this->coupons()->targets(),
            'summary' => $coupons->summary(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $target = $request->query->getString('target');
        $known = array_key_exists($target, $this->coupons()->targets());
        $form = $this->createForm(StoreCouponForm::class, [
            'type' => StoreCouponType::Percent->value,
            'scope' => $known ? StoreCouponManager::SELECTION : StoreCouponManager::ALL,
            'targets' => $known ? [$target] : [],
            'combinable' => true,
            'enabled' => true,
        ]);

        if ($this->submit($form, $request, fn (array $data): array => $this->coupons()->save(new StoreCoupon(), $data))) {
            $this->addFlash('success', 'store_coupon.created');

            return $this->redirectToRoute('admin_store_coupon_index');
        }

        return $this->renderPage('store_coupon/create.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $coupon = $this->coupons()->find($id);
        $form = $this->createForm(StoreCouponForm::class, $this->coupons()->data($coupon));

        if ($this->submit($form, $request, fn (array $data): array => $this->coupons()->save($coupon, $data))) {
            $this->addFlash('success', 'store_coupon.saved');

            return $this->redirectToRoute('admin_store_coupon_index');
        }

        return $this->renderPage('store_coupon/edit.html.twig', ['form' => $form, 'coupon' => $coupon]);
    }

    #[Route('/{id}/toggle', name: 'toggle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function toggle(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'store_coupon.saved',
            fn () => $this->coupons()->toggle($this->coupons()->find($id), $request->request->getString('enabled') === '1'),
            'admin_store_coupon_index',
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'store_coupon.deleted',
            fn () => $this->coupons()->delete($this->coupons()->find($id)),
            'admin_store_coupon_index',
        );
    }

    private function coupons(): StoreCouponManager
    {
        return $this->get(StoreCouponManager::class);
    }
}
