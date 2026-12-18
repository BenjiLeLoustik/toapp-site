<?php

declare(strict_types=1);

namespace App\Form\Admin\Country;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class CountryEditForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->checkbox($builder, 'enabled');
    }
}
