<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\AdminRoleManager;
use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Role\RoleTranslationForm;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/roles/{id}/translations', name: 'role_translation_')]
#[IsGranted(AdminPermission::Roles->value)]
class RoleTranslationController extends AdminBaseController
{
    #[Route('/{locale}', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function edit(Request $request, int $id, string $locale): Response
    {
        $language = $this->locales()->get($locale);
        $source = $this->locales()->source();
        $role = $this->roles()->find($id);
        $form = $this->createForm(RoleTranslationForm::class, $this->roles()->translation($role, $locale));

        if ($this->submit($form, $request, fn (array $data) => $this->roles()->saveTranslation($role, $locale, $data))) {
            $this->addFlash('success', 'content.saved');

            return $this->redirectToRoute('admin_role_translation_edit', ['id' => $id, 'locale' => $locale]);
        }

        return $this->renderPage('role/translation.html.twig', [
            'role' => $role,
            'form' => $form,
            'locale' => $language,
            'locales' => $this->locales()->all(),
            'removable' => $locale !== $source && $role->getTranslation($locale) !== null,
        ]);
    }

    #[Route('/{locale}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'locale' => self::LOCALE_PATTERN])]
    public function delete(Request $request, int $id, string $locale): Response
    {
        return $this->perform(
            $request,
            'content.removed',
            fn () => $this->roles()->removeTranslation($this->roles()->find($id), $locale),
            'admin_role_edit',
            ['id' => $id],
        );
    }

    private function roles(): AdminRoleManager
    {
        return $this->get(AdminRoleManager::class);
    }
}
