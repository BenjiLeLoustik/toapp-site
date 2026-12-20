<?php

declare(strict_types=1);

namespace App\Form\Memory;

use App\Form\Event\EventReportForm;
use App\Profile\Report\Enum\UserReportReason;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class MemoryReportForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $reasons = [];

        foreach (UserReportReason::cases() as $reason) {
            $reasons[$reason->label()] = $reason->value;
        }

        $builder
            ->add('target', HiddenType::class, [
                'label' => false,
                'attr' => [
                    'data-modal-fill' => 'target',
                ],
                'constraints' => [
                    new NotBlank('memory.report_target'),
                ],
            ])
            ->add('reason', ChoiceType::class, [
                'label' => 'profile.report.reason',
                'choices' => $reasons,
                'expanded' => true,
                'constraints' => [
                    new NotBlank('event_report.reason'),
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'event.report.message',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'maxlength' => EventReportForm::MESSAGE_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: EventReportForm::MESSAGE_MAX_LENGTH, maxMessage: 'event_report.message'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'memory_report',
        ];
    }
}
