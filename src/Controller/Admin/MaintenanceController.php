<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Website\MaintenanceCreateForm;
use App\Form\Admin\Website\MaintenanceEditForm;
use App\Repository\WebsiteMaintenanceRepository;
use App\Website\MaintenanceManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/maintenances', name: 'maintenance_')]
#[IsGranted(AdminPermission::Maintenances->value)]
class MaintenanceController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('maintenance/index.html.twig', [
            'rows' => $this->get(WebsiteMaintenanceRepository::class)->findBy([], ['id' => 'DESC']),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(MaintenanceCreateForm::class, ['allowedIps' => $request->getClientIp()]);
        $maintenance = null;

        if ($this->submit($form, $request, function (array $data) use (&$maintenance): void {
            $maintenance = $this->maintenances()->create($data);
        })) {
            $this->addFlash('success', 'maintenance.created');

            return $this->redirectToRoute('admin_maintenance_edit', ['id' => $maintenance->getId()]);
        }

        return $this->renderPage('maintenance/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $maintenance = $this->maintenances()->find($id);
        $form = $this->createForm(MaintenanceEditForm::class, $this->maintenances()->settings($maintenance));

        if ($this->submit($form, $request, fn (array $data) => $this->maintenances()->updateSettings($maintenance, $data))) {
            $this->addFlash('success', 'maintenance.saved');

            return $this->redirectToRoute('admin_maintenance_edit', ['id' => $id]);
        }

        return $this->renderPage('maintenance/edit.html.twig', [
            'maintenance' => $maintenance,
            'form' => $form,
            'locales' => $this->locales()->all(),
            'clientIp' => $request->getClientIp(),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'maintenance.deleted',
            fn () => $this->maintenances()->delete($this->maintenances()->find($id)),
            'admin_maintenance_index',
        );
    }

    private function maintenances(): MaintenanceManager
    {
        return $this->get(MaintenanceManager::class);
    }
}
