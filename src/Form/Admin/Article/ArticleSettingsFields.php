<?php

declare(strict_types=1);

namespace App\Form\Admin\Article;

use App\Article\Enum\ArticleStatus;
use App\Repository\ArticleCategoryRepository;
use NeoPHP\Component\Form\Model\FormBuilder;

trait ArticleSettingsFields
{
    public function __construct(
        private ArticleCategoryRepository $categories,
    ) {
    }

    protected function addSettingsFields(FormBuilder $builder): void
    {
        $statuses = [];
        $categories = [];

        foreach (ArticleStatus::cases() as $status) {
            $statuses['article.status.' . $status->value] = $status->value;
        }

        foreach ($this->categories->findAllForAdmin() as $category) {
            $categories[$category->translate()?->getName() ?? (string) $category->getId()] = $category->getId();
        }

        $this->choice($builder, 'status', $statuses);
        $this->choice($builder, 'category', $categories, 'fields.category_none');
        $this->image($builder, 'cover');
    }
}
