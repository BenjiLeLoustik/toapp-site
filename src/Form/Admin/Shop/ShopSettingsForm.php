<?php

declare(strict_types=1);

namespace App\Form\Admin\Shop;

use App\Form\Admin\AbstractAdminForm;
use App\Payment\Enum\PaymentMode;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class ShopSettingsForm extends AbstractAdminForm
{
    private const MINIMUM_MIN = 1;

    private const MINIMUM_MAX = 1000;

    private const FEE_MAX = 50;

    private const RATE_MAX = 100;

    private const DELAY_MAX = 180;

    private const STEP = 0.01;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $modes = [];

        foreach (PaymentMode::cases() as $mode) {
            $modes['shop.payment.modes.' . $mode->value] = $mode->value;
        }

        $this->checkbox($builder, 'shopOpen', 'fields.shopOpen_help');
        $builder->add('paymentMode', ChoiceType::class, [
            'label' => 'fields.paymentMode',
            'choices' => $modes,
            'expanded' => true,
            'constraints' => [new NotBlank('admin.blank')],
        ]);
        $this->checkbox($builder, 'boostsOpen', 'fields.boostsOpen_help');
        $this->checkbox($builder, 'withdrawalsOpen', 'fields.withdrawalsOpen_help');
        $this->number($builder, 'withdrawalMinimum', self::MINIMUM_MIN, self::MINIMUM_MAX, 'admin.withdrawal_minimum');
        $this->number($builder, 'withdrawalFee', 0, self::FEE_MAX, 'admin.withdrawal_fee');
        $this->number($builder, 'vatRate', 0, self::RATE_MAX, 'admin.rate');
        $this->number($builder, 'taxRate', 0, self::RATE_MAX, 'admin.rate');
        $builder->add('withdrawalDelay', IntegerType::class, [
            'label' => 'fields.withdrawalDelay',
            'help' => 'fields.withdrawalDelay_help',
            'attr' => ['min' => 0, 'max' => self::DELAY_MAX, 'inputmode' => 'numeric'],
            'constraints' => [
                new NotBlank('admin.blank'),
                new Range(min: 0, max: self::DELAY_MAX, notInRangeMessage: 'admin.withdrawal_delay'),
            ],
        ]);
    }

    private function number(FormBuilder $builder, string $name, int $min, int $max, string $message): void
    {
        $builder->add($name, NumberType::class, [
            'label' => 'fields.' . $name,
            'help' => 'fields.' . $name . '_help',
            'scale' => TikoFormatter::DECIMALS,
            'html5' => true,
            'attr' => ['min' => $min, 'max' => $max, 'step' => self::STEP],
            'constraints' => [
                new NotBlank('admin.blank'),
                new Range(min: $min, max: $max, notInRangeMessage: $message),
            ],
        ]);
    }
}
