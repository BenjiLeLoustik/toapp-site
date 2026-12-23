<?php

declare(strict_types=1);

namespace App\Form\Admin\EstablishmentAmenity;

use NeoPHP\Component\Form\Model\FormBuilder;

trait EstablishmentAmenityContentFields
{
    protected function addContentFields(FormBuilder $builder): void
    {
        $this->text($builder, 'name', 100);
    }
}
