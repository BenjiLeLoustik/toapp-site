<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Country\CountryManager;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CheckboxType;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ShippingZoneForm extends AbstractAdminForm
{
    use StoreFields;

    public const MAX_RATES = 30;

    public function __construct(
        private CountryManager $countries,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', 100, options: [
            'label' => 'store_zone.form.name',
            'help' => 'store_zone.form.name_help',
        ]);
        $builder->add('countries', ChoiceType::class, [
            'label' => $this->translator->translate('store_zone.form.countries', [], 'admin_messages'),
            'choices' => $this->countries->names(),
            'multiple' => true,
            'translation_domain' => false,
            'constraints' => [new Count(min: 1, minMessage: 'admin.zone_countries')],
        ]);

        foreach (['postalPrefixes', 'excludedPrefixes'] as $name) {
            $this->text($builder, $name, 1000, false, [
                'label' => 'store_zone.form.' . $name,
                'help' => 'store_zone.form.' . $name . '_help',
                'attr' => ['autocomplete' => 'off'],
            ]);
        }

        $this->text($builder, 'delay', 100, false, [
            'label' => 'store_zone.form.delay',
            'help' => 'store_zone.form.delay_help',
        ]);
        $this->amount($builder, 'freeFrom', 'store_zone.form.freeFrom', 'store_zone.form.freeFrom_help', false);
        $builder
            ->add('enabled', CheckboxType::class, [
                'label' => 'store_zone.form.enabled',
                'help' => 'store_zone.form.enabled_help',
                'required' => false,
            ])
            ->add('rates', CollectionType::class, [
                'label' => false,
                'entry_type' => ShippingRateForm::class,
                'allow_add' => true,
                'allow_delete' => true,
                'required' => false,
                'constraints' => [
                    new Count(min: 1, max: self::MAX_RATES, minMessage: 'admin.rate_required', maxMessage: 'admin.rate_too_many'),
                ],
            ]);
    }
}
