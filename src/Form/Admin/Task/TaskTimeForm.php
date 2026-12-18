<?php

declare(strict_types=1);

namespace App\Form\Admin\Task;

use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\IntegerType;
use NeoPHP\Component\Validator\Constraint\Range;

class TaskTimeForm extends AbstractAdminForm
{
    public const HOURS_MAX = 99;

    public const MINUTES_MAX = 59;

    public const NOTE_MAX_LENGTH = 255;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->number($builder, 'hours', self::HOURS_MAX);
        $this->number($builder, 'minutes', self::MINUTES_MAX);
        $this->text($builder, 'note', self::NOTE_MAX_LENGTH, false);
    }

    private function number(FormBuilder $builder, string $name, int $max): void
    {
        $builder->add($name, IntegerType::class, [
            'label' => 'fields.' . $name,
            'required' => false,
            'attr' => ['min' => 0, 'max' => $max, 'inputmode' => 'numeric'],
            'constraints' => [new Range(min: 0, max: $max, notInRangeMessage: 'admin.task.time')],
        ]);
    }
}
