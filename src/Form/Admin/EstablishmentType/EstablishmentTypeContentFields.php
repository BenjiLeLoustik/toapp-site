<?php

declare(strict_types=1);

namespace App\Form\Admin\EstablishmentType;

use NeoPHP\Component\Form\Model\FormBuilder;

trait EstablishmentTypeContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 100);
    }
}
