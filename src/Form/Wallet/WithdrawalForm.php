<?php

declare(strict_types=1);

namespace App\Form\Wallet;

use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class WithdrawalForm extends AbstractForm
{
    private const STEP = 0.01;

    private const AMOUNT_MAX = 100000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('amount', NumberType::class, [
                'label' => 'wallet.withdraw.amount',
                'scale' => TikoFormatter::DECIMALS,
                'html5' => true,
                'attr' => [
                    'min' => self::STEP,
                    'max' => self::AMOUNT_MAX,
                    'step' => self::STEP,
                ],
                'constraints' => [
                    new NotBlank('withdrawal.amount'),
                    new Range(min: self::STEP, max: self::AMOUNT_MAX, notInRangeMessage: 'withdrawal.amount'),
                ],
            ])
            ->add('rate', HiddenType::class, [
                'constraints' => [new NotBlank('withdrawal.amount')],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'wallet_withdrawal',
        ];
    }
}
