<?php

declare(strict_types=1);

namespace App\Form\Profile;

use App\Form\Event\EventReportForm;
use App\Profile\Report\Enum\UserReportReason;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class UserReportForm extends AbstractForm
{
    public function buildForm(FormBuilder $builder, array $options): void
    {
        $reasons = [];

        foreach (UserReportReason::cases() as $reason) {
            $reasons[$reason->label()] = $reason->value;
        }

        $builder
            ->add('review', HiddenType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'data-modal-fill' => 'review',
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
                    'rows' => 5,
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
            'csrf_token_id' => 'profile_report',
        ];
    }
}
