<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Access\Enum\AdminPermission;
use App\Controller\BaseController;
use App\Page\Enum\PageType;
use App\Page\PageContent;
use App\Repository\WebsitePageRepository;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'page_')]
class PageController extends BaseController
{
    #[Route('/{type}', name: 'show', methods: ['GET'], requirements: ['type' => PageType::PATTERN])]
    public function show(string $type): Response
    {
        $page = $this->get(WebsitePageRepository::class)->findOneByType(PageType::from($type));
        $translation = $page?->translate();

        if ($translation === null || (!$page->isEnabled() && !$this->isGranted(AdminPermission::Pages->value))) {
            throw new NotFoundException('page.not_found');
        }

        return $this->renderPage('page/show.html.twig', [
            'page' => $page,
            'translation' => $translation,
            'content' => $this->get(PageContent::class)->fill($translation->getContent()),
        ]);
    }
}
