<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Access\Enum\AdminPermission;
use App\Controller\AdminBaseController;
use App\Controller\AjaxController;
use App\Page\PageContent;
use App\Page\PageManager;
use App\Repository\WebsitePageRepository;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Markdown\MarkdownManagerInterface;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/pages', name: 'page_')]
#[IsGranted(AdminPermission::Pages->value)]
class PageController extends AdminBaseController
{
    private const PREVIEW_MAX_LENGTH = 60000;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $pages = $this->get(WebsitePageRepository::class)->findAllForAdmin();
        $missing = [];

        foreach ($pages as $page) {
            $missing[$page->getId()] = count($this->get(PageContent::class)->missing((string) $page->translate()?->getContent()));
        }

        return $this->renderPage('page/index.html.twig', [
            'rows' => $pages,
            'missing' => $missing,
            'locales' => $this->locales()->all(),
        ]);
    }

    #[Route('/preview', name: 'preview', methods: ['POST'])]
    #[Csrf(AjaxController::CSRF_ID)]
    public function preview(Request $request): Response
    {
        $content = mb_substr($request->request->getString('content'), 0, self::PREVIEW_MAX_LENGTH);

        return $this->json([
            'html' => $this->get(MarkdownManagerInterface::class)->toSafeHtml($this->get(PageContent::class)->fill($content)),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET'], requirements: ['id' => self::ID_PATTERN])]
    public function edit(int $id): Response
    {
        return $this->redirectToRoute('admin_page_translation_edit', [
            'id' => $this->pages()->find($id)->getId(),
            'locale' => $this->locales()->source(),
        ]);
    }

    #[Route('/{id}/toggle', name: 'toggle', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function toggle(Request $request, int $id): Response
    {
        $enabled = $request->request->getString('enabled') === '1';

        return $this->perform(
            $request,
            $enabled ? 'page.shown' : 'page.hidden',
            fn () => $this->pages()->setEnabled($this->pages()->find($id), $enabled),
            'admin_page_index',
        );
    }

    private function pages(): PageManager
    {
        return $this->get(PageManager::class);
    }
}
