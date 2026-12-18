<?php

declare(strict_types=1);

namespace App\Form\Admin\Locale;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class LocaleEditForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->checkbox($builder, 'enabled');
    }
}
