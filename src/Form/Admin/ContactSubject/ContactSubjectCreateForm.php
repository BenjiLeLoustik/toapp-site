<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactSubject;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ContactSubjectCreateForm extends AbstractAdminForm
{
    use ContactSubjectContentFields;
    use ContactSubjectSettingsFields;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->addContentFields($builder);
        $this->addSettingsFields($builder);
    }
}
