<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Store\Discount\DiscountEditor;
use App\Store\Discount\StoreDiscountType;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

trait StoreFields
{
    protected function amount(FormBuilder $builder, string $name, string $label, ?string $help = null, bool $required = true): void
    {
        $builder->add($name, NumberType::class, [
            'label' => $label,
            'help' => $help,
            'required' => $required,
            'scale' => TikoFormatter::DECIMALS,
            'html5' => true,
            'attr' => ['min' => 0, 'max' => 10000, 'step' => 0.01],
            'constraints' => $this->rules(0, 10000, 'admin.store_amount', $required),
        ]);
    }

    protected function whole(FormBuilder $builder, string $name, string $label, int $min, int $max, ?string $help = null, bool $required = false): void
    {
        $builder->add($name, IntegerType::class, [
            'label' => $label,
            'help' => $help,
            'required' => $required,
            'attr' => ['min' => $min, 'max' => $max, 'inputmode' => 'numeric'],
            'constraints' => $this->rules($min, $max, 'admin.store_number', $required),
        ]);
    }

    protected function kilograms(FormBuilder $builder, string $name, string $label, int $max, ?string $help = null, bool $required = false): void
    {
        $builder->add($name, NumberType::class, [
            'label' => $label,
            'help' => $help,
            'required' => $required,
            'scale' => 3,
            'html5' => true,
            'attr' => ['min' => 0.001, 'max' => $max, 'step' => 0.001],
            'constraints' => $this->rules(0.001, $max, 'admin.store_number', $required),
        ]);
    }

    protected function day(FormBuilder $builder, string $name, string $label, ?string $help = null): void
    {
        $builder->add($name, DateType::class, [
            'label' => $label,
            'help' => $help,
            'required' => false,
        ]);
    }

    protected function discountValue(FormBuilder $builder, string $label, ?string $help = null): void
    {
        $builder->add('discountValue', NumberType::class, [
            'label' => $label,
            'help' => $help,
            'required' => false,
            'scale' => TikoFormatter::DECIMALS,
            'html5' => true,
            'attr' => ['min' => 0.01, 'max' => 10000, 'step' => 'any'],
            'constraints' => $this->rules(0.01, 10000, 'admin.store_number', false),
        ]);
    }

    protected function discount(FormBuilder $builder, bool $inheritable = false): void
    {
        $choices = [];

        foreach ([...($inheritable ? [DiscountEditor::INHERITED] : []), DiscountEditor::NONE, ...array_column(StoreDiscountType::cases(), 'value')] as $choice) {
            $choices['store_product.discount.types.' . $choice] = $choice;
        }

        $builder->add('discountType', ChoiceType::class, [
            'label' => 'store_product.discount.type',
            'choices' => $choices,
            'constraints' => [new NotBlank('admin.blank')],
        ]);
        $this->discountValue($builder, 'store_product.discount.value');
        $this->day($builder, 'discountStartsAt', 'store_product.discount.starts_at');
        $this->day($builder, 'discountEndsAt', 'store_product.discount.ends_at');
    }

    protected function rules(float $min, float $max, string $message, bool $required): array
    {
        return [
            ...($required ? [new NotBlank('admin.blank')] : []),
            new Range(min: $min, max: $max, notInRangeMessage: $message),
        ];
    }
}
