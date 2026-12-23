<?php

declare(strict_types=1);

namespace App\Form\Admin\EstablishmentAmenity;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class EstablishmentAmenityCreateForm extends AbstractAdminForm
{
    use EstablishmentAmenityContentFields;
    use EstablishmentAmenitySettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
