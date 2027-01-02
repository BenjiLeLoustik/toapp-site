<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Event\Boost\BoostOfferManager;
use App\Event\Enum\BoostFormat;
use App\Form\Admin\BoostOffer\BoostOfferForm;
use App\Repository\BoostOfferRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/boost-offers', name: 'offer_')]
#[IsGranted(AdminPermission::BoostOffers->value)]
class BoostOfferController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('offer/index.html.twig', [
            'rows' => $this->get(BoostOfferRepository::class)->findAllForAdmin(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(BoostOfferForm::class, ['format' => BoostFormat::Top->value, 'enabled' => true]);

        if ($this->submit($form, $request, fn (array $data) => $this->offers()->create($data))) {
            $this->addFlash('success', 'offer.created');

            return $this->redirectToRoute('admin_offer_index');
        }

        return $this->renderPage('offer/create.html.twig', ['form' => $form]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, BoostOfferRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $offer = $this->offers()->find($id);
        $form = $this->createForm(BoostOfferForm::class, $this->offers()->data($offer));

        if ($this->submit($form, $request, fn (array $data) => $this->offers()->update($offer, $data))) {
            $this->addFlash('success', 'offer.saved');

            return $this->redirectToRoute('admin_offer_index');
        }

        return $this->renderPage('offer/edit.html.twig', ['form' => $form, 'offer' => $offer]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'offer.deleted',
            fn () => $this->offers()->delete($this->offers()->find($id)),
            'admin_offer_index',
        );
    }

    private function offers(): BoostOfferManager
    {
        return $this->get(BoostOfferManager::class);
    }
}
