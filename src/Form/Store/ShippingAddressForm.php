<?php

declare(strict_types=1);

namespace App\Form\Store;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ShippingAddressForm extends AbstractForm
{
    private const FIELDS = [
        'firstName' => [100, 'given-name', true],
        'lastName' => [100, 'family-name', true],
        'address' => [150, 'address-line1', true],
        'addressExtra' => [150, 'address-line2', false],
        'postalCode' => [12, 'postal-code', true],
        'cityName' => [100, 'address-level2', true],
        'phone' => [30, 'tel', false],
    ];

    public function __construct(
        private TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        foreach (self::FIELDS as $name => [$max, $autocomplete, $required]) {
            $constraints = [new Length(max: $max, maxMessage: 'admin.too_long')];

            if ($required) {
                array_unshift($constraints, new NotBlank('admin.blank'));
            }

            if ($name === 'phone') {
                $constraints[] = new Regex('/^[0-9 +().\/-]*$/D', message: 'admin.phone');
            }

            $builder->add($name, TextType::class, [
                'label' => 'store.address.' . $name,
                'required' => $required,
                'attr' => [
                    'maxlength' => $max,
                    'autocomplete' => $autocomplete,
                    ...($name === 'phone' ? ['inputmode' => 'tel'] : []),
                ],
                'constraints' => $constraints,
            ]);
        }

        $builder->add('countryCode', ChoiceType::class, [
            'label' => $this->translator->translate('store.address.countryCode'),
            'choices' => $options['countries'],
            'translation_domain' => false,
            'constraints' => [new NotBlank('admin.blank')],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'shipping_address',
            'countries' => [],
        ];
    }
}
