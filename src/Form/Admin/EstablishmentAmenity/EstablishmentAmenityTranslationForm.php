<?php

declare(strict_types=1);

namespace App\Form\Admin\EstablishmentAmenity;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class EstablishmentAmenityTranslationForm extends AbstractAdminForm
{
    use EstablishmentAmenityContentFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
    }
}
