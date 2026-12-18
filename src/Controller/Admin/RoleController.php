<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\AdminRoleManager;
use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Dashboard\Enum\DashboardWidget;
use App\Entity\AdminRole;
use App\Form\Admin\Role\RoleCreateForm;
use App\Form\Admin\Role\RoleEditForm;
use App\Repository\AdminRoleRepository;
use App\Repository\UserRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/roles', name: 'role_')]
#[IsGranted(AdminPermission::Roles->value)]
class RoleController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('role/index.html.twig', [
            'rows' => $this->get(AdminRoleRepository::class)->findAllOrdered(),
            'members' => $this->get(UserRepository::class)->countByAdminRole(),
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(RoleCreateForm::class, $this->roles()->settings(new AdminRole()));
        $role = null;

        if ($this->submit($form, $request, function (array $data) use (&$role): void {
            $role = $this->roles()->create($data);
        })) {
            $this->addFlash('success', 'role.created');

            return $this->redirectToRoute('admin_role_edit', ['id' => $role->getId()]);
        }

        return $this->renderPage('role/create.html.twig', [
            'form' => $form,
            'locale' => $this->locales()->get($this->locales()->source()),
            'permissions' => AdminPermission::grantable(),
            'widgets' => DashboardWidget::cases(),
        ]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, AdminRoleRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $role = $this->roles()->find($id);
        $form = $this->createForm(RoleEditForm::class, $this->roles()->settings($role));

        if ($this->submit($form, $request, fn (array $data) => $this->roles()->updateSettings($role, $data))) {
            $this->addFlash('success', 'role.saved');

            return $this->redirectToRoute('admin_role_edit', ['id' => $id]);
        }

        return $this->renderPage('role/edit.html.twig', [
            'form' => $form,
            'role' => $role,
            'locales' => $this->locales()->all(),
            'permissions' => AdminPermission::grantable(),
            'widgets' => DashboardWidget::cases(),
            'members' => $this->get(UserRepository::class)->findByAdminRole($role),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'role.deleted',
            fn () => $this->roles()->delete($this->roles()->find($id)),
            'admin_role_index',
        );
    }

    private function roles(): AdminRoleManager
    {
        return $this->get(AdminRoleManager::class);
    }
}
