<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Form\Admin\SocialLink\SocialLinkForm;
use App\Repository\WebsiteSocialLinkRepository;
use App\SocialLink\SocialLinkManager;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/social-links', name: 'social_link_')]
#[IsGranted(AdminPermission::SocialLinks->value)]
class SocialLinkController extends AdminBaseController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->renderPage('social_link/index.html.twig', [
            'rows' => $this->get(WebsiteSocialLinkRepository::class)->findAllForAdmin(),
        ]);
    }

    #[Route('/create', name: 'create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $form = $this->createForm(SocialLinkForm::class, ['enabled' => true]);

        if ($this->submit($form, $request, function (array $data): void {
            $this->links()->create($data);
        })) {
            $this->addFlash('success', 'social_link.created');

            return $this->redirectToRoute('admin_social_link_index');
        }

        return $this->renderPage('social_link/create.html.twig', ['form' => $form]);
    }

    #[Route('/reorder', name: 'reorder', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function sort(Request $request): Response
    {
        return $this->reorder($request, WebsiteSocialLinkRepository::class);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(Request $request, int $id): Response
    {
        $link = $this->links()->find($id);
        $form = $this->createForm(SocialLinkForm::class, $this->links()->data($link));

        if ($this->submit($form, $request, fn (array $data) => $this->links()->update($link, $data))) {
            $this->addFlash('success', 'social_link.saved');

            return $this->redirectToRoute('admin_social_link_index');
        }

        return $this->renderPage('social_link/edit.html.twig', [
            'link' => $link,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/toggle', name: 'toggle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function toggle(Request $request, int $id): Response
    {
        $enabled = $request->request->getString('enabled') === '1';

        return $this->perform(
            $request,
            $enabled ? 'social_link.shown' : 'social_link.hidden',
            fn () => $this->links()->setEnabled($this->links()->find($id), $enabled),
            'admin_social_link_index',
        );
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        return $this->perform(
            $request,
            'social_link.deleted',
            fn () => $this->links()->delete($this->links()->find($id)),
            'admin_social_link_index',
        );
    }

    private function links(): SocialLinkManager
    {
        return $this->get(SocialLinkManager::class);
    }
}
