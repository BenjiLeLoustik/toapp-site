<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactDetail;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ContactDetailEditForm extends AbstractAdminForm
{
    use ContactDetailSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addSettingsFields($builder);
    }
}
