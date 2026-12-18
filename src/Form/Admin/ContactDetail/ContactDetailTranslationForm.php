<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactDetail;

use App\Contact\Enum\ContactDetailType;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;

class ContactDetailTranslationForm extends AbstractAdminForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', 60, options: ['help' => 'fields.detail_name_help']);

        $value = ['label' => 'detail.types.' . $options['type']?->value, 'help' => 'fields.detail_translated_value_help'];

        match ($options['type']) {
            ContactDetailType::Link => $this->text($builder, 'value', 500, false, $value),
            ContactDetailType::Text => $this->textarea($builder, 'value', 500, 4, false, $value),
            default => null,
        };
    }

    public function configureOptions(): array
    {
        return [...parent::configureOptions(), 'type' => null];
    }
}
