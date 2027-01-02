<?php

declare(strict_types=1);

namespace App\Form\Admin\MembershipPlan;

use App\Event\Enum\BoostFormat;
use App\Icon\IconReference;
use App\Membership\Enum\PlanFeature;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Form\Type\NumberType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Range;
use NeoPHP\Component\Validator\Constraint\Regex;

trait MembershipPlanSettingsFields
{
    protected function addSettingsFields(FormBuilder $builder, bool $standard): void
    {
        $formats = [];

        foreach (BoostFormat::cases() as $format) {
            $formats['offer.formats.' . $format->value] = $format->value;
        }

        $this->text($builder, 'icon', IconReference::MAX_LENGTH, options: [
            'attr' => ['data-icon-picker' => ''],
            'constraints' => [new Regex(IconReference::PATTERN, message: 'admin.icon')],
        ]);

        if (!$standard) {
            $builder->add('price', NumberType::class, [
                'label' => 'plan.form.price',
                'help' => 'plan.form.price_help',
                'scale' => TikoFormatter::DECIMALS,
                'html5' => true,
                'attr' => ['min' => 0, 'max' => 1000, 'step' => 0.01],
                'constraints' => [
                    new NotBlank('admin.blank'),
                    new Range(min: 0, max: 1000, notInRangeMessage: 'admin.plan_price'),
                ],
            ]);
        }

        $builder
            ->add('eventLimit', IntegerType::class, [
                'label' => 'plan.form.event_limit',
                'help' => 'plan.form.event_limit_help',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 1000, 'inputmode' => 'numeric'],
                'constraints' => [new Range(min: 0, max: 1000, notInRangeMessage: 'admin.plan_limit')],
            ])
            ->add('pageLimit', IntegerType::class, [
                'label' => 'plan.form.page_limit',
                'help' => 'plan.form.page_limit_help',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 1000, 'inputmode' => 'numeric'],
                'constraints' => [new Range(min: 0, max: 1000, notInRangeMessage: 'admin.plan_limit')],
            ])
            ->add('eventFormat', ChoiceType::class, [
                'label' => 'plan.form.event_format',
                'help' => 'plan.form.event_format_help',
                'choices' => $formats,
                'placeholder' => 'plan.form.no_format',
                'required' => false,
            ]);
        $builder->add('features', ChoiceType::class, [
            'label' => 'plan.form.features',
            'choices' => PlanFeature::cases(),
            'choice_label' => static fn (PlanFeature $feature): string => 'plan.features.' . $feature->value . '.label',
            'multiple' => true,
            'expanded' => true,
            'required' => false,
        ]);

        if (!$standard) {
            $this->checkbox($builder, 'featured', 'plan.form.featured_help');
            $this->checkbox($builder, 'enabled', 'plan.form.enabled_help');
        }
    }
}
