<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Form\Admin\Icon\IconCreateForm;
use App\Form\Admin\Icon\IconEditForm;
use App\Icon\Enum\IconPack;
use App\Icon\IconManager;
use App\Icon\IconUsage;
use App\Repository\WebsiteIconRepository;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/icons', name: 'icon_')]
#[IsGranted(AdminPermission::Icons->value)]
class IconController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $icons = $this->get(WebsiteIconRepository::class)->findAllForAdmin();

        return $this->renderPage('icon/index.html.twig', [
            'rows' => $icons,
            'usages' => $this->get(IconUsage::class)->counts($icons),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(IconCreateForm::class, ['pack' => IconPack::Svg->value]);

        if ($this->submit($form, $request, function (array $data, FormInterface $form): void {
            $this->icons()->create($data, $form->get('file')->getData());
        })) {
            $this->addFlash('success', 'website_icon.created');

            return $this->redirectToRoute('admin_icon_index');
        }

        return $this->renderPage('icon/create.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $icon = $this->icons()->find($id);
        $form = $this->createForm(IconEditForm::class, $this->icons()->data($icon));

        if ($this->submit($form, $request, function (array $data, FormInterface $form) use ($icon): void {
            $this->icons()->update($icon, $data, $form->get('file')->getData());
        })) {
            $this->addFlash('success', 'website_icon.saved');

            return $this->redirectToRoute('admin_icon_index');
        }

        return $this->renderPage('icon/edit.html.twig', [
            'form' => $form,
            'icon' => $icon,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'website_icon.deleted',
            fn () => $this->icons()->delete($this->icons()->find($id)),
            'admin_icon_index',
        );
    }

    private function icons(): IconManager
    {
        return $this->get(IconManager::class);
    }
}
