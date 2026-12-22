<?php

declare(strict_types=1);

namespace App\Form\Admin\Locale;

use NeoPHP\Component\Form\Model\FormBuilder;

class LocaleEditForm extends AbstractLocaleForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->settings($builder);
    }
}
