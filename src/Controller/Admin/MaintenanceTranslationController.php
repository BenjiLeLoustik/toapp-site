<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Website\MaintenanceTranslationForm;
use App\Website\MaintenanceManager;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/maintenances/{id}/translations', name: 'maintenance_translation_')]
#[IsGranted(AdminPermission::Maintenances->value)]
class MaintenanceTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $maintenance = $this->maintenances()->find($id);
        $form = $this->createForm(MaintenanceTranslationForm::class, $this->maintenances()->translation($maintenance, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->maintenances()->saveTranslation($maintenance, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_maintenance_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('maintenance/translation.html.twig', [
            'maintenance' => $maintenance,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $maintenance->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->maintenances()->removeTranslation($this->maintenances()->find($id), $locale),
            'admin_maintenance_edit',
            ['id' => $id],
        );
    }

    private function maintenances(): MaintenanceManager
    {
        return $this->get(MaintenanceManager::class);
    }
}
