<?php

declare(strict_types=1);

namespace App\Form\Admin\EstablishmentType;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class EstablishmentTypeEditForm extends AbstractAdminForm
{
    use EstablishmentTypeSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder);
    }
}
