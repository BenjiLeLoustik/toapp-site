<?php

declare(strict_types=1);

namespace App\Form\Admin\Locale;

use App\Form\Admin\AbstractAdminForm;
use App\Website\LocaleManager;
use NeoPHP\Component\Form\Model\FormBuilder;

class LocaleCreateForm extends AbstractAdminForm
{
    public function __construct(
        private LocaleManager $locales,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->choice($builder, 'code', $this->locales->available());
        $this->checkbox($builder, 'enabled');
    }
}
