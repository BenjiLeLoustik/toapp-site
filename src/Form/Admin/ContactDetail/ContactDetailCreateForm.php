<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactDetail;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ContactDetailCreateForm extends AbstractAdminForm
{
    use ContactDetailSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', 60, options: ['help' => 'fields.detail_name_help']);
        $this->addSettingsFields($builder);
    }
}
