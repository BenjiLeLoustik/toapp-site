<?php

declare(strict_types=1);

namespace App\Form\Admin\Locale;

use App\Form\Admin\AbstractAdminForm;
use App\Shared\Enum\TextDirection;
use App\Shared\Translation\EnumTranslator;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;

abstract class AbstractLocaleForm extends AbstractAdminForm
{
    public function __construct(
        private EnumTranslator $enums,
    ) {
    }

    protected function settings(FormBuilder $builder): void
    {
        $directions = [];

        foreach (TextDirection::cases() as $direction) {
            $directions[$this->enums->translate($direction)] = $direction->value;
        }

        $builder->add('textDirection', ChoiceType::class, [
            'label' => 'fields.textDirection',
            'help' => 'fields.textDirection_help',
            'choices' => $directions,
            'placeholder' => 'fields.textDirection_automatic',
            'required' => false,
        ]);
        $this->checkbox($builder, 'enabled');
    }
}
