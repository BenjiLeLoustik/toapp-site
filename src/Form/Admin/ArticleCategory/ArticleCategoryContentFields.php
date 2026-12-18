<?php

declare(strict_types=1);

namespace App\Form\Admin\ArticleCategory;

use NeoPHP\Component\Form\Model\FormBuilder;

trait ArticleCategoryContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 100);
    }
}
