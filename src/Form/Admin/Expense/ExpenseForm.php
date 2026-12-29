<?php

declare(strict_types=1);

namespace App\Form\Admin\Expense;

use App\Expense\Enum\ExpenseCategory;
use App\Expense\Enum\ExpenseRecurrence;
use App\Form\Admin\AbstractAdminForm;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;

class ExpenseForm extends AbstractAdminForm
{
    private const AMOUNT_MAX = 1000000;

    private const STEP = 0.01;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'name', 150, options: ['label' => 'expense.form.name']);
        $this->select($builder, 'category', ExpenseCategory::cases());
        $builder->add('amount', NumberType::class, [
            'label' => 'expense.form.amount',
            'help' => 'expense.form.amount_help',
            'scale' => TikoFormatter::DECIMALS,
            'html5' => true,
            'attr' => ['min' => self::STEP, 'max' => self::AMOUNT_MAX, 'step' => self::STEP],
            'constraints' => [
                new NotBlank('admin.blank'),
                new Range(min: self::STEP, max: self::AMOUNT_MAX, notInRangeMessage: 'admin.expense_amount'),
            ],
        ]);
        $this->select($builder, 'recurrence', ExpenseRecurrence::cases());
        $builder
            ->add('spentOn', DateType::class, [
                'label' => 'expense.form.spentOn',
                'help' => 'expense.form.spentOn_help',
                'constraints' => [new NotBlank('admin.blank')],
            ])
            ->add('endsOn', DateType::class, [
                'label' => 'expense.form.endsOn',
                'help' => 'expense.form.endsOn_help',
                'required' => false,
            ]);
    }

    private function select(FormBuilder $builder, string $name, array $cases): void
    {
        $choices = [];

        foreach ($cases as $case) {
            $choices['expense.' . $name . '.' . $case->value] = $case->value;
        }

        $builder->add($name, ChoiceType::class, [
            'label' => 'expense.form.' . $name,
            'choices' => $choices,
            'constraints' => [new NotBlank('admin.blank')],
        ]);
    }
}
