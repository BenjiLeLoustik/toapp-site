<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Validator\Constraint\Count;

class EstablishmentPricesForm extends AbstractForm
{
    public const MAX_ITEMS = 80;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder->add('prices', CollectionType::class, [
            'label' => false,
            'entry_type' => EstablishmentPriceForm::class,
            'allow_add' => true,
            'allow_delete' => true,
            'required' => false,
            'constraints' => [
                new Count(max: self::MAX_ITEMS, maxMessage: 'establishment.prices.too_many'),
            ],
        ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'establishment_prices',
        ];
    }
}
