<?php

declare(strict_types=1);

namespace App\Form\Admin\Locale;

use App\Shared\Translation\EnumTranslator;
use App\Website\LocaleManager;
use NeoPHP\Component\Form\Model\FormBuilder;

class LocaleCreateForm extends AbstractLocaleForm
{
    public function __construct(
        private LocaleManager $locales,
        EnumTranslator $enums,
    ) {
        parent::__construct($enums);
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->choice($builder, 'code', $this->locales->available());
        $this->settings($builder);
    }
}
