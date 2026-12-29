<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Establishment\EstablishmentTypeManager;
use App\Form\Admin\EstablishmentType\EstablishmentTypeCreateForm;
use App\Form\Admin\EstablishmentType\EstablishmentTypeEditForm;
use App\Icon\Enum\Icon;
use App\Repository\EstablishmentRepository;
use App\Repository\EstablishmentTypeRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/establishment-types', name: 'place_type_')]
#[IsGranted(AdminPermission::EstablishmentTypes->value)]
class EstablishmentTypeController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('establishment_type/index.html.twig', [
            'rows' => $this->get(EstablishmentTypeRepository::class)->findAllForAdmin(),
            'establishmentCounts' => $this->get(EstablishmentRepository::class)->countByType(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(EstablishmentTypeCreateForm::class, ['icon' => Icon::Store->value, 'enabled' => true]);
        $type = null;

        if ($this->submit($form, $request, function (array $data) use (&$type): void {
            $type = $this->types()->create($data);
        })) {
            $this->addFlash('success', 'establishment_type.created');

            return $this->redirectToRoute('admin_place_type_edit', ['id' => $type->getId()]);
        }

        return $this->renderPage('establishment_type/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, EstablishmentTypeRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $type = $this->types()->find($id);
        $form = $this->createForm(EstablishmentTypeEditForm::class, $this->types()->settings($type));

        if ($this->submit($form, $request, fn (array $data) => $this->types()->updateSettings($type, $data))) {
            $this->addFlash('success', 'establishment_type.saved');

            return $this->redirectToRoute('admin_place_type_edit', ['id' => $id]);
        }

        return $this->renderPage('establishment_type/edit.html.twig', [
            'type' => $type,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'establishment_type.deleted',
            fn () => $this->types()->delete($this->types()->find($id)),
            'admin_place_type_index',
        );
    }

    private function types(): EstablishmentTypeManager
    {
        return $this->get(EstablishmentTypeManager::class);
    }
}
