<?php

declare(strict_types=1);

namespace App\Form\Admin\Currency;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Component\Validator\Constraint\Regex;

class CurrencyForm extends AbstractAdminForm
{
    private const CODE_PATTERN = '/^\s*[A-Za-z]{3}\s*$/';

    private const RATE_PATTERN = '/^\s*\d{1,9}(?:[.,]\d{1,10})?\s*$/';

    private const DECIMALS_MAX = 4;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        if ($options['creation']) {
            $this->text($builder, 'code', 3, true, [
                'label' => 'fields.currencyCode',
                'help' => 'fields.currencyCode_help',
                'constraints' => [new Regex(self::CODE_PATTERN, message: 'admin.currency_code')],
            ]);
        }

        if (!$options['base']) {
            $this->text($builder, 'rate', 20, true, [
                'label' => 'fields.rate',
                'help' => 'fields.rate_help',
                'attr' => ['inputmode' => 'decimal'],
                'constraints' => [new Regex(self::RATE_PATTERN, message: 'admin.currency_rate')],
            ]);
        }

        $this->text($builder, 'symbol', 10, false, ['help' => 'fields.symbol_help']);
        $builder->add('decimals', IntegerType::class, [
            'label' => 'fields.decimals',
            'help' => 'fields.decimals_help',
            'attr' => ['min' => 0, 'max' => self::DECIMALS_MAX],
            'constraints' => [
                new NotBlank('admin.blank'),
                new Range(min: 0, max: self::DECIMALS_MAX, notInRangeMessage: 'admin.currency_decimals'),
            ],
        ]);
        $this->checkbox($builder, 'enabled', 'fields.currency_enabled_help');
    }

    public function configureOptions(): array
    {
        return [
            ...parent::configureOptions(),
            'creation' => false,
            'base' => false,
        ];
    }
}
