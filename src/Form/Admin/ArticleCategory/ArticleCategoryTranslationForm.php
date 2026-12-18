<?php

declare(strict_types=1);

namespace App\Form\Admin\ArticleCategory;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ArticleCategoryTranslationForm extends AbstractAdminForm
{
    use ArticleCategoryContentFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
    }
}
