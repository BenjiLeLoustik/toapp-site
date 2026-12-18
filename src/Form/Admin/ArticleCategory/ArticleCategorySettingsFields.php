<?php

declare(strict_types=1);

namespace App\Form\Admin\ArticleCategory;

use NeoPHP\Component\Form\Model\FormBuilder;

trait ArticleCategorySettingsFields
{
    protected function addSettingsFields(FormBuilder $builder): void
    {
        $this->checkbox($builder, 'enabled');
    }
}
