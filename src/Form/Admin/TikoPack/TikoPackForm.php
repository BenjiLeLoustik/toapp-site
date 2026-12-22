<?php

declare(strict_types=1);

namespace App\Form\Admin\TikoPack;

use App\Form\Admin\AbstractAdminForm;
use App\Wallet\Shop\Enum\PackDiscount;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class TikoPackForm extends AbstractAdminForm
{
    public const AMOUNT_MIN = 1;

    public const AMOUNT_MAX = 1000;

    private const STEP = 0.01;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $types = [];

        foreach (PackDiscount::cases() as $type) {
            $types['tiko_pack.form.discount_types.' . $type->value] = $type->value;
        }

        $this->amount($builder, 'tikos', self::AMOUNT_MIN, 'admin.tiko_pack_amount');
        $builder->add('discountType', ChoiceType::class, [
            'label' => 'tiko_pack.form.discountType',
            'choices' => $types,
            'placeholder' => 'tiko_pack.form.discount_types.none',
            'required' => false,
        ]);
        $this->amount($builder, 'discount', self::STEP, 'admin.tiko_pack_discount', false);
        $this->checkbox($builder, 'featured', 'tiko_pack.form.featured_help');
        $this->checkbox($builder, 'enabled', 'tiko_pack.form.enabled_help');
    }

    private function amount(FormBuilder $builder, string $name, float $min, string $message, bool $required = true): void
    {
        $builder->add($name, NumberType::class, [
            'label' => 'tiko_pack.form.' . $name,
            'help' => 'tiko_pack.form.' . $name . '_help',
            'required' => $required,
            'scale' => TikoFormatter::DECIMALS,
            'html5' => true,
            'attr' => [
                'min' => $min,
                'max' => self::AMOUNT_MAX,
                'step' => self::STEP,
            ],
            'constraints' => [
                ...($required ? [new NotBlank('admin.blank')] : []),
                new Range(min: $min, max: self::AMOUNT_MAX, notInRangeMessage: $message),
            ],
        ]);
    }
}
