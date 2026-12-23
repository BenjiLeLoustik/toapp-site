<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\TikoPack\TikoPackForm;
use App\Repository\TikoPackRepository;
use App\Wallet\Shop\ShopPayment;
use App\Wallet\Shop\TikoPackManager;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/tiko-packs', name: 'tiko_pack_')]
#[IsGranted(AdminPermission::TikoPacks->value)]
class TikoPackController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('tiko_pack/index.html.twig', [
            'rows' => $this->get(TikoPackRepository::class)->findAllForAdmin(),
            'payment' => $this->get(ShopPayment::class),
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(TikoPackForm::class, ['enabled' => true, 'featured' => false]);

        if ($this->submit($form, $request, fn (array $data): array => $this->packs()->create($data))) {
            $this->addFlash('success', 'tiko_pack.created');

            return $this->redirectToRoute('admin_tiko_pack_index');
        }

        return $this->renderPage('tiko_pack/create.html.twig', [
            'form' => $form,
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, TikoPackRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $pack = $this->packs()->find($id);
        $form = $this->createForm(TikoPackForm::class, $this->packs()->data($pack));

        if ($this->submit($form, $request, fn (array $data): array => $this->packs()->update($pack, $data))) {
            $this->addFlash('success', 'tiko_pack.saved');

            return $this->redirectToRoute('admin_tiko_pack_index');
        }

        return $this->renderPage('tiko_pack/edit.html.twig', [
            'form' => $form,
            'pack' => $pack,
            'currency' => TikoFormatter::VALUE_CURRENCY,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'tiko_pack.deleted',
            fn () => $this->packs()->delete($this->packs()->find($id)),
            'admin_tiko_pack_index',
        );
    }

    private function packs(): TikoPackManager
    {
        return $this->get(TikoPackManager::class);
    }
}
