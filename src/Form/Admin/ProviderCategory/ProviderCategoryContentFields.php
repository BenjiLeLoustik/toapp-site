<?php

declare(strict_types=1);

namespace App\Form\Admin\ProviderCategory;

use NeoPHP\Component\Form\Model\FormBuilder;

trait ProviderCategoryContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 100);
    }
}
