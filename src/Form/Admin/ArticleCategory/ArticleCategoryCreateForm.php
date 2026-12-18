<?php

declare(strict_types=1);

namespace App\Form\Admin\ArticleCategory;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ArticleCategoryCreateForm extends AbstractAdminForm
{
    use ArticleCategoryContentFields;
    use ArticleCategorySettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
