<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Access\Enum\AdminPermission;
use App\Article\ArticleViews;
use App\Controller\BaseController;
use App\Entity\ArticleCategory;
use App\Repository\ArticleRepository;
use App\Repository\ArticleCategoryRepository;
use App\Service\FormatContext;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/blog', name: 'blog_')]
class BlogController extends BaseController
{
    private const ARTICLES_PER_PAGE = 9;

    private const RELATED_LIMIT = 3;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $categoryIds = $this->articles()->findPublishedCategoryIds();
        $categories = array_values(array_filter(
            $this->get(ArticleCategoryRepository::class)->findEnabled(),
            static fn (ArticleCategory $category): bool => in_array($category->getId(), $categoryIds, true),
        ));
        $slug = $request->query->getString('category');
        $category = $slug === '' ? null : $this->findCategory($categories, $slug);
        $pages = max(1, (int) ceil($this->articles()->countPublished($category) / self::ARTICLES_PER_PAGE));
        $page = max(1, (int) $request->query->getString('page', '1'));

        if ($page > $pages) {
            throw new NotFoundException('article.page_not_found');
        }

        return $this->renderPage('blog/index.html.twig', [
            'articles' => $this->articles()->findPublished(
                $category,
                self::ARTICLES_PER_PAGE,
                ($page - 1) * self::ARTICLES_PER_PAGE,
            ),
            'categories' => $categories,
            'category' => $category,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    #[Route('/{slug}', name: 'show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(string $slug, Request $request): Response
    {
        $article = $this->articles()->findOneBySlug($slug, $this->get(FormatContext::class)->locale());

        if ($article === null || (!$article->isPublished() && !$this->isGranted(AdminPermission::Articles->value))) {
            throw new NotFoundException('article.not_found');
        }

        $translation = $article->translate();

        if ($translation->getSlug() !== $slug) {
            return $this->redirectToRoute('blog_show', ['slug' => $translation->getSlug()]);
        }

        $this->get(ArticleViews::class)->record($article, $request);

        return $this->renderPage('blog/show.html.twig', [
            'article' => $article,
            'translation' => $translation,
            'related' => $this->articles()->findLatest(self::RELATED_LIMIT, $article),
        ]);
    }

    private function findCategory(array $categories, string $slug): ArticleCategory
    {
        foreach ($categories as $category) {
            if ($category->translate()->getSlug() === $slug) {
                return $category;
            }
        }

        throw new NotFoundException('article.category_not_found');
    }

    private function articles(): ArticleRepository
    {
        return $this->get(ArticleRepository::class);
    }
}
