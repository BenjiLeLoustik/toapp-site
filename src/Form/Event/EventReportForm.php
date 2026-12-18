<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Event\Report\Enum\ReportReason;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class EventReportForm extends AbstractForm
{
    public const MESSAGE_MAX_LENGTH = 1000;

    public const EMAIL_MAX_LENGTH = 180;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $reasons = [];

        foreach (ReportReason::cases() as $reason) {
            $reasons[$reason->label()] = $reason->value;
        }

        $builder
            ->add('reason', ChoiceType::class, [
                'label' => 'event.report.reason',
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
                    'rows' => 6,
                    'maxlength' => self::MESSAGE_MAX_LENGTH,
                ],
                'constraints' => [
                    new Length(max: self::MESSAGE_MAX_LENGTH, maxMessage: 'event_report.message'),
                ],
            ])
            ->add('subject', TextType::class, [
                'label' => false,
                'required' => false,
            ]);

        if ($options['guest']) {
            $builder->add('email', EmailType::class, [
                'label' => 'event.report.email',
                'attr' => [
                    'maxlength' => self::EMAIL_MAX_LENGTH,
                    'autocomplete' => 'email',
                ],
                'constraints' => [
                    new NotBlank('event_report.email'),
                    new Email('event_report.email'),
                    new Length(max: self::EMAIL_MAX_LENGTH, maxMessage: 'event_report.email'),
                ],
            ]);
        }
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'event_report',
            'label' => false,
            'guest' => false,
        ];
    }
}
