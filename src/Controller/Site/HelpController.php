<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Access\Enum\AdminPermission;
use App\Audience\AudienceRecorder;
use App\Audience\Enum\AudienceSubject;
use App\Audience\VisitorFilter;
use App\Controller\BaseController;
use App\Entity\HelpArticle;
use App\Entity\HelpCategory;
use App\Help\HelpSearcher;
use App\Help\HelpVoter;
use App\Repository\HelpArticleRepository;
use App\Repository\HelpCategoryRepository;
use App\Service\FormatContext;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Csrf\Attribute\Csrf;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/help', name: 'help_')]
class HelpController extends BaseController
{
    private const CSRF_ID = 'help_feedback';

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = mb_substr(trim($request->query->getString('q')), 0, HelpSearcher::MAX_LENGTH);
        $groups = $this->groups();

        return $this->renderPage('help/index.html.twig', [
            'query' => $query,
            'results' => $query === '' ? [] : $this->get(HelpSearcher::class)->search($query, $this->get(VisitorFilter::class)->isHuman($request)),
            'groups' => $groups,
            'featured' => array_values(array_filter(
                array_merge([], ...array_column($groups, 'articles')),
                static fn (HelpArticle $article): bool => $article->isFeatured(),
            )),
        ]);
    }

    #[Route('/category/{slug}', name: 'category', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function category(string $slug): Response
    {
        $groups = $this->groups();

        foreach ($groups as $group) {
            foreach ($group['category']->getTranslations() as $translation) {
                if ($translation->getSlug() === $slug) {
                    $current = $group['category']->translate()->getSlug();

                    return $current === $slug
                        ? $this->renderPage('help/category.html.twig', $group + ['groups' => $groups])
                        : $this->redirectToRoute('help_category', ['slug' => $current]);
                }
            }
        }

        throw new NotFoundException('help.category_not_found');
    }

    #[Route('/{slug}', name: 'show', methods: ['GET'], requirements: ['slug' => self::SLUG_PATTERN])]
    public function show(string $slug, Request $request): Response
    {
        $article = $this->article($slug);
        $translation = $article->translate();

        if ($translation->getSlug() !== $slug) {
            return $this->redirectToRoute('help_show', ['slug' => $translation->getSlug()]);
        }

        if ($article->isVisible()) {
            $this->get(AudienceRecorder::class)->view(AudienceSubject::HelpArticle, (int) $article->getId(), $request);
        }

        return $this->renderPage('help/show.html.twig', [
            'article' => $article,
            'translation' => $translation,
            'vote' => $this->get(HelpVoter::class)->find($article, $this->getUser()),
            'commentLength' => HelpVoter::COMMENT_LENGTH,
            'csrfId' => self::CSRF_ID,
            'related' => array_values(array_filter(
                $this->get(HelpArticleRepository::class)->findVisible(),
                static fn (HelpArticle $item): bool => $item->getCategory() === $article->getCategory(),
            )),
        ]);
    }

    #[Route('/{slug}/feedback', name: 'feedback', methods: ['POST'], requirements: ['slug' => self::SLUG_PATTERN])]
    #[Csrf(self::CSRF_ID)]
    public function feedback(string $slug, Request $request): Response
    {
        $article = $this->article($slug);
        $helpful = $request->request->getString('helpful');
        $voter = $this->get(HelpVoter::class);

        if (!$article->isVisible()) {
            throw new NotFoundException('help.not_found');
        }

        if (in_array($helpful, ['0', '1'], true)) {
            $voter->vote($article, $this->getUser(), $helpful === '1');
        } else {
            $voter->comment($article, $this->getUser(), $request->request->getString('comment'));
        }

        return $this->redirect($this->generateUrl('help_show', ['slug' => $article->translate()->getSlug()]) . '#help-feedback');
    }

    private function groups(): array
    {
        $articles = [];

        foreach ($this->get(HelpArticleRepository::class)->findVisible() as $article) {
            $articles[$article->getCategory()->getId()][] = $article;
        }

        $groups = array_map(static fn (HelpCategory $category): array => [
            'category' => $category,
            'articles' => $articles[$category->getId()] ?? [],
        ], $this->get(HelpCategoryRepository::class)->findEnabled());

        return array_values(array_filter($groups, static fn (array $group): bool => $group['articles'] !== []));
    }

    private function article(string $slug): HelpArticle
    {
        $article = $this->get(HelpArticleRepository::class)->findOneBySlug($slug, $this->get(FormatContext::class)->locale());

        if ($article === null || (!$article->isVisible() && !$this->isGranted(AdminPermission::HelpArticles->value))) {
            throw new NotFoundException('help.not_found');
        }

        return $article;
    }
}
