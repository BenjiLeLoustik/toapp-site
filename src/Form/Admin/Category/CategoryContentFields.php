<?php

declare(strict_types=1);

namespace App\Form\Admin\Category;

use NeoPHP\Component\Form\Model\FormBuilder;

trait CategoryContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 100);
        $this->textarea($builder, 'description', 255, 3, false);
    }
}
