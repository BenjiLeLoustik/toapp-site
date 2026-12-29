<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\Store\ShippingZoneForm;
use App\Repository\ShippingZoneRepository;
use App\Store\ShippingZoneManager;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/store-zones', name: 'store_zone_')]
#[IsGranted(AdminPermission::StoreZones->value)]
class StoreZoneController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(ShippingZoneRepository $zones): Response
    {
        return $this->renderPage('store_zone/index.html.twig', [
            'rows' => $zones->findAllForAdmin(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(ShippingZoneForm::class, ['enabled' => true, 'rates' => [['maxWeight' => 500, 'price' => null]]]);

        if ($this->submit($form, $request, fn (array $data): array => $this->zones()->create($data))) {
            $this->addFlash('success', 'store_zone.created');

            return $this->redirectToRoute('admin_store_zone_index');
        }

        return $this->renderPage('store_zone/create.html.twig', [
            'form' => $form,
            'maxRates' => ShippingZoneForm::MAX_RATES,
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, ShippingZoneRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $zone = $this->zones()->find($id);
        $form = $this->createForm(ShippingZoneForm::class, $this->zones()->data($zone));

        if ($this->submit($form, $request, fn (array $data): array => $this->zones()->update($zone, $data))) {
            $this->addFlash('success', 'store_zone.saved');

            return $this->redirectToRoute('admin_store_zone_index');
        }

        return $this->renderPage('store_zone/edit.html.twig', [
            'zone' => $zone,
            'form' => $form,
            'maxRates' => ShippingZoneForm::MAX_RATES,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'store_zone.deleted',
            fn () => $this->zones()->delete($this->zones()->find($id)),
            'admin_store_zone_index',
        );
    }

    private function zones(): ShippingZoneManager
    {
        return $this->get(ShippingZoneManager::class);
    }
}
