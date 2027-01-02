<?php

declare(strict_types=1);

namespace App\Form\Admin\BoostOffer;

use App\Event\Enum\BoostFormat;
use App\Form\Admin\AbstractAdminForm;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class BoostOfferForm extends AbstractAdminForm
{
    private const DAYS_MAX = 365;

    private const PRICE_MAX = 1000;

    private const STEP = 0.01;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $formats = [];

        foreach (BoostFormat::cases() as $format) {
            $formats['offer.formats.' . $format->value] = $format->value;
        }

        $this->choice($builder, 'format', $formats);
        $builder
            ->add('days', IntegerType::class, [
                'label' => 'offer.form.days',
                'attr' => ['min' => 1, 'max' => self::DAYS_MAX, 'inputmode' => 'numeric'],
                'constraints' => [
                    new NotBlank('admin.blank'),
                    new Range(min: 1, max: self::DAYS_MAX, notInRangeMessage: 'admin.boost_days'),
                ],
            ])
            ->add('price', NumberType::class, [
                'label' => 'offer.form.price',
                'help' => 'offer.form.price_help',
                'scale' => TikoFormatter::DECIMALS,
                'html5' => true,
                'attr' => ['min' => self::STEP, 'max' => self::PRICE_MAX, 'step' => self::STEP],
                'constraints' => [
                    new NotBlank('admin.blank'),
                    new Range(min: self::STEP, max: self::PRICE_MAX, notInRangeMessage: 'admin.boost_price'),
                ],
            ]);
        $this->checkbox($builder, 'enabled', 'offer.form.enabled_help');
    }
}
