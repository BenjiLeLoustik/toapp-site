<?php

declare(strict_types=1);

namespace App\Form\Admin\Store;

use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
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

    protected function rules(float $min, float $max, string $message, bool $required): array
    {
        return [
            ...($required ? [new NotBlank('admin.blank')] : []),
            new Range(min: $min, max: $max, notInRangeMessage: $message),
        ];
    }
}
