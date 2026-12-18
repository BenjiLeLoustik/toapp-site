<?php

declare(strict_types=1);

namespace App\Form\Admin\Task;

use App\Dashboard\Task\Enum\AdminTaskPriority;
use App\Form\Admin\AbstractAdminForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;

class AdminTaskForm extends AbstractAdminForm
{
    public const TITLE_MAX_LENGTH = 150;

    public const DESCRIPTION_MAX_LENGTH = 5000;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $this->text($builder, 'title', self::TITLE_MAX_LENGTH);

        $builder->add('assignees', ChoiceType::class, [
            'label' => 'fields.assignees',
            'choices' => $options['admins'],
            'multiple' => true,
            'required' => false,
        ]);

        $this->textarea($builder, 'description', self::DESCRIPTION_MAX_LENGTH, 6, false);

        $this->choice($builder, 'status', $options['statuses']);
        $this->choice($builder, 'priority', $this->priorities());
        $this->choice($builder, 'space', $options['spaces'], 'task.no_space');

        $builder->add('dueAt', DateType::class, [
            'label' => 'fields.dueAt',
            'required' => false,
        ]);
    }

    public function configureOptions(): array
    {
        return [
            ...parent::configureOptions(),
            'admins' => [],
            'statuses' => [],
            'spaces' => [],
        ];
    }

    private function priorities(): array
    {
        $choices = [];

        foreach (AdminTaskPriority::cases() as $case) {
            $choices[$case->label()] = $case->value;
        }

        return $choices;
    }
}
