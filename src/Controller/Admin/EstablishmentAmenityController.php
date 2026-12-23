<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Entity\EstablishmentAmenity;
use App\Establishment\EstablishmentAmenityManager;
use App\Form\Admin\EstablishmentAmenity\EstablishmentAmenityCreateForm;
use App\Form\Admin\EstablishmentAmenity\EstablishmentAmenityEditForm;
use App\Repository\EstablishmentAmenityRepository;
use App\Repository\EstablishmentRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/establishment-amenities', name: 'place_amenity_')]
#[IsGranted(AdminPermission::EstablishmentAmenities->value)]
class EstablishmentAmenityController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('establishment_amenity/index.html.twig', [
            'rows' => $this->get(EstablishmentAmenityRepository::class)->findAllForAdmin(),
            'establishmentCounts' => $this->get(EstablishmentRepository::class)->countByAmenity(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(EstablishmentAmenityCreateForm::class, ['icon' => EstablishmentAmenity::DEFAULT_ICON, 'enabled' => true]);
        $amenity = null;

        if ($this->submit($form, $request, function (array $data) use (&$amenity): void {
            $amenity = $this->amenities()->create($data);
        })) {
            $this->addFlash('success', 'establishment_amenity.created');

            return $this->redirectToRoute('admin_place_amenity_edit', ['id' => $amenity->getId()]);
        }

        return $this->renderPage('establishment_amenity/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, EstablishmentAmenityRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $amenity = $this->amenities()->find($id);
        $form = $this->createForm(EstablishmentAmenityEditForm::class, $this->amenities()->settings($amenity));

        if ($this->submit($form, $request, fn (array $data) => $this->amenities()->updateSettings($amenity, $data))) {
            $this->addFlash('success', 'establishment_amenity.saved');

            return $this->redirectToRoute('admin_place_amenity_edit', ['id' => $id]);
        }

        return $this->renderPage('establishment_amenity/edit.html.twig', [
            'amenity' => $amenity,
            'form' => $form,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'establishment_amenity.deleted',
            fn () => $this->amenities()->delete($this->amenities()->find($id)),
            'admin_place_amenity_index',
        );
    }

    private function amenities(): EstablishmentAmenityManager
    {
        return $this->get(EstablishmentAmenityManager::class);
    }
}
