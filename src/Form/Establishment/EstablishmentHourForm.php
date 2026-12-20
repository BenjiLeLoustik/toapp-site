<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use App\Establishment\EstablishmentSchedule;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Component\Validator\Constraint\Regex;

class EstablishmentHourForm extends AbstractForm
{
    public const TIME_PATTERN = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $days = [];

        foreach (EstablishmentSchedule::DAYS as $day) {
            $days['establishment.days.' . $day] = (string) $day;
        }

        $builder->add('day', ChoiceType::class, [
            'label' => 'establishment.fields.day',
            'choices' => $days,
            'constraints' => [
                new NotBlank('establishment.hours.day_blank'),
            ],
        ]);

        foreach (['opensAt' => 'opens', 'closesAt' => 'closes'] as $field => $key) {
            $builder->add($field, ClockTimeType::class, [
                'label' => 'establishment.fields.' . $key,
                'attr' => [
                    'step' => 300,
                ],
                'constraints' => [
                    new NotBlank('establishment.hours.time_blank'),
                    new Regex(self::TIME_PATTERN, message: 'establishment.hours.time_invalid'),
                ],
            ]);
        }
    }
}
