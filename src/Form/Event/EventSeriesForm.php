<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Event\Enum\EventFrequency;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EventSeriesForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('frequency', ChoiceType::class, [
                'label' => 'my_event.dates.frequency',
                'choices' => self::frequencies(),
                'expanded' => true,
                'constraints' => [
                    new NotBlank('event_create.repeat.blank'),
                ],
            ])
            ->add('until', DateType::class, [
                'label' => 'my_event.dates.until',
                'help' => 'my_event.dates.until_help',
                'constraints' => [
                    new NotBlank('event_create.repeat_until.blank'),
                ],
            ]);
    }

    public static function frequencies(): array
    {
        $choices = [];

        foreach (EventFrequency::cases() as $frequency) {
            $choices['my_event.dates.frequencies.' . $frequency->value . '.label'] = $frequency->value;
        }

        return $choices;
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_series',
        ];
    }
}
