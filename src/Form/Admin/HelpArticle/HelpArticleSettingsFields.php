<?php

declare(strict_types=1);

namespace App\Form\Admin\HelpArticle;

use App\Icon\IconReference;
use App\Repository\HelpCategoryRepository;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Validator\Constraint\Regex;

trait HelpArticleSettingsFields
{
    public function __construct(
        private HelpCategoryRepository $categories,
    ) {
    }

    protected function addSettingsFields(FormBuilder $builder): void
    {
        $categories = [];

        foreach ($this->categories->findAllForAdmin() as $category) {
            $categories[$category->translate()?->getName() ?? (string) $category->getId()] = $category->getId();
        }

        $this->choice($builder, 'category', $categories);
        $this->text($builder, 'icon', IconReference::MAX_LENGTH, options: [
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex(IconReference::PATTERN, message: 'admin.icon')],
        ]);
        $this->checkbox($builder, 'featured', 'fields.help_featured_help');
        $this->checkbox($builder, 'enabled');
    }
}
