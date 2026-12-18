<?php

declare(strict_types=1);

namespace App\Form\Admin\Log;

use App\Form\Admin\AbstractAdminForm;
use App\Log\Enum\LogLevel;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;

class LogExportForm extends AbstractAdminForm
{
    public const SCOPE_ALL = 'all';

    public const SCOPE_CUSTOM = 'custom';

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('scope', ChoiceType::class, [
                'label' => 'log.export.scope',
                'choices' => [
                    'log.export.all.label' => self::SCOPE_ALL,
                    'log.export.custom.label' => self::SCOPE_CUSTOM,
                ],
                'expanded' => true,
            ])
            ->add('channels', ChoiceType::class, [
                'label' => 'log.export.channels',
                'choices' => $options['channels'],
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('levels', ChoiceType::class, [
                'label' => 'log.export.levels',
                'choices' => LogLevel::cases(),
                'choice_label' => static fn (LogLevel $level): string => 'log.level.' . $level->value,
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('from', DateType::class, [
                'label' => 'log.export.from',
                'required' => false,
            ])
            ->add('to', DateType::class, [
                'label' => 'log.export.to',
                'required' => false,
            ]);
    }

    public function configureOptions(): array
    {
        return [
            ...parent::configureOptions(),
            'channels' => [],
        ];
    }
}
