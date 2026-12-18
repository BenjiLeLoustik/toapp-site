<?php

declare(strict_types=1);

namespace App\Form\Reservation;

use App\Entity\EventOption;
use App\Form\Event\EventOptionForm;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Validator\Constraint\Range;

class ReservationExtrasForm extends AbstractForm
{
    private const FIELD_PREFIX = 'option_';

    public static function fieldName(EventOption $option): string
    {
        return self::FIELD_PREFIX . $option->getId();
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        foreach ($options['extras'] as $extra) {
            $max = $extra->getMaxQuantity() ?? EventOptionForm::QUANTITY_MAX;

            $builder->add(self::fieldName($extra), IntegerType::class, [
                'label' => $extra->getName(),
                'empty_data' => '0',
                'attr' => [
                    'min' => 0,
                    'max' => $max,
                ],
                'constraints' => [
                    new Range(min: 0, max: $max, notInRangeMessage: 'reservation.extra.range'),
                ],
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            'extras' => [],
        ];
    }
}