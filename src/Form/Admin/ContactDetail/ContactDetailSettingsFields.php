<?php

declare(strict_types=1);

namespace App\Form\Admin\ContactDetail;

use App\Contact\ContactDetailValue;
use App\Contact\Enum\ContactDetailType;
use App\Icon\IconReference;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Validator\Constraint\Regex;

trait ContactDetailSettingsFields
{
    public function __construct(
        private ContactDetailValue $values,
    ) {
    }

    protected function addSettingsFields(FormBuilder $builder): void
    {
        $types = [];

        foreach (ContactDetailType::cases() as $type) {
            $types['detail.types.' . $type->value] = $type->value;
        }

        $this->choice($builder, 'type', $types);
        $this->addValueFields($builder);
        $this->text($builder, 'icon', IconReference::MAX_LENGTH, false, [
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex(IconReference::PATTERN, message: 'admin.icon')],
        ]);
        $this->checkbox($builder, 'enabled', 'fields.detail_enabled_help');
    }

    private function addValueFields(FormBuilder $builder): void
    {
        $this->choice($builder, 'phoneCountry', $this->values->phoneCountries());
        $this->text($builder, 'phone', 30, false, ['attr' => ['inputmode' => 'tel', 'autocomplete' => 'off']]);
        $this->text($builder, 'emailName', 64, false, ['attr' => ['autocomplete' => 'off', 'autocapitalize' => 'none', 'spellcheck' => 'false']]);
        $this->choice($builder, 'emailDomain', $this->values->domains());
        $this->text($builder, 'emailCustom', 180, false, ['attr' => ['autocomplete' => 'off', 'autocapitalize' => 'none', 'spellcheck' => 'false', 'inputmode' => 'url']]);
        $this->text($builder, 'street', 200, false);
        $this->text($builder, 'postalCode', 20, false);
        $this->text($builder, 'city', 100, false);
        $this->choice($builder, 'country', $this->values->countries());
        $this->text($builder, 'link', 500, false, ['attr' => ['inputmode' => 'url'], 'help' => 'fields.detail_link_help']);
        $this->textarea($builder, 'text', 500, 4, false);
    }
}
