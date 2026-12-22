<?php

declare(strict_types=1);

namespace App\Form\Admin\Wallet;

use App\Form\Admin\AbstractAdminForm;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Component\Validator\Constraint\Regex;

class WalletOperationForm extends AbstractAdminForm
{
    public const AMOUNT_MIN = 0.01;

    public const AMOUNT_MAX = 10000;

    public const REASON_MAX_LENGTH = 200;

    private const REFERENCE_PATTERN = '/^[A-Z0-9]{10}$/';

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $operations = [];

        foreach (WalletTransactionType::manual() as $type) {
            $operations['wallet.operation.' . $type->value] = $type->value;
        }

        $this->choice($builder, 'operation', $operations);

        $builder->add('amount', NumberType::class, [
            'label' => 'fields.wallet_amount',
            'scale' => TikoFormatter::DECIMALS,
            'html5' => true,
            'attr' => [
                'min' => self::AMOUNT_MIN,
                'max' => self::AMOUNT_MAX,
                'step' => self::AMOUNT_MIN,
            ],
            'constraints' => [
                new NotBlank('admin.blank'),
                new Range(min: self::AMOUNT_MIN, max: self::AMOUNT_MAX, notInRangeMessage: 'admin.wallet_amount'),
            ],
        ]);

        $this->text($builder, 'reason', self::REASON_MAX_LENGTH, true, [
            'label' => 'fields.wallet_reason',
            'help' => 'wallet.operation.reason_help',
        ]);

        $builder->add('reference', HiddenType::class, [
            'constraints' => [
                new NotBlank('admin.blank'),
                new Regex(self::REFERENCE_PATTERN, message: 'admin.blank'),
            ],
        ]);
    }
}
