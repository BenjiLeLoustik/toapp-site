<?php

declare(strict_types=1);

namespace App\Shared\Translation;

use App\Entity\ContactSettings;
use App\Entity\ShopSettings;
use App\Repository\AdminRoleRepository;
use App\Repository\ArticleCategoryRepository;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\ContactDetailRepository;
use App\Repository\ContactSubjectRepository;
use App\Repository\HelpArticleRepository;
use App\Repository\HelpCategoryRepository;
use App\Repository\MembershipPlanRepository;
use App\Repository\ShopSettingsRepository;
use App\Repository\WebsitePageRepository;
use App\Website\WebsiteContext;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;

class TranslationProgress
{
    public function __construct(
        private TranslationStorage $storage,
        private ContentLocales $locales,
        private WebsiteContext $website,
        private ArticleRepository $articles,
        private ArticleCategoryRepository $articleCategories,
        private CategoryRepository $categories,
        private HelpArticleRepository $helpArticles,
        private HelpCategoryRepository $helpCategories,
        private MembershipPlanRepository $plans,
        private WebsitePageRepository $pages,
        private ContactSubjectRepository $subjects,
        private ContactDetailRepository $details,
        private AdminRoleRepository $roles,
        private ShopSettingsRepository $shopSettings,
    ) {
    }

    public function languages(): array
    {
        $storage = $this->storage;
        $contents = $this->contents();
        $undefined = count($storage->undefined());
        $totals = [];
        $names = [];
        $disabled = $storage->disabledLocales();
        $languages = [];

        foreach ($storage->domains() as $domain) {
            $totals[$domain] = count($storage->source($domain));
        }

        foreach ($this->locales->all() as $locale) {
            $names[$locale->getCode()] = $locale->getNativeName();
        }

        foreach ($storage->locales() as $code) {
            $domains = [];

            foreach ($totals as $domain => $total) {
                $domains[$domain] = ['total' => $total, 'missing' => count($storage->missing($code, $domain))];
            }

            $missing = ['interface' => array_sum(array_column($domains, 'missing'))];
            $total = array_sum($totals);

            if (isset($names[$code])) {
                foreach ($contents as $type => $entities) {
                    $total += count($entities);
                    $missing[$type] = count(array_filter(
                        $entities,
                        static fn (TranslatableInterface $entity): bool => $entity->getTranslation($code) === null,
                    ));
                }
            }

            $languages[$code] = [
                'name' => $names[$code] ?? strtoupper($code),
                'enabled' => !in_array($code, $disabled, true),
                'percent' => (int) floor(($total - array_sum($missing)) * 100 / max(1, $total)),
                'domains' => $domains,
                'todo' => array_filter(['undefined' => $undefined] + $missing),
            ];
        }

        return $languages;
    }

    private function contents(): array
    {
        return [
            'article' => $this->articles->findAllForAdmin(),
            'category' => $this->categories->findAllForAdmin(),
            'blog_category' => $this->articleCategories->findAllForAdmin(),
            'help_article' => $this->helpArticles->findAllForAdmin(),
            'help_category' => $this->helpCategories->findAllForAdmin(),
            'plan' => $this->plans->findAllForAdmin(),
            'page' => $this->pages->findAllForAdmin(),
            'subject' => $this->subjects->findAllForAdmin(),
            'detail' => $this->details->findAllForAdmin(),
            'inbox' => array_filter([$this->website->contact()], fn (?ContactSettings $settings): bool => $settings?->getTranslation($this->locales->source()) !== null),
            'shop' => array_filter([$this->shopSettings->current()], fn (?ShopSettings $settings): bool => $settings?->getTranslation($this->locales->source()) !== null),
            'role' => $this->roles->findAllOrdered(),
            'config' => array_filter([$this->website->config()]),
        ];
    }
}
