<?php

declare(strict_types=1);

namespace App\Form\Contact;

use App\Repository\ContactSubjectRepository;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class ContactForm extends AbstractForm
{
    public const NAME_MAX_LENGTH = 100;

    public const EMAIL_MAX_LENGTH = 180;

    public const DETAIL_MAX_LENGTH = 150;

    public const MESSAGE_MAX_LENGTH = 3000;

    public function __construct(
        private ContactSubjectRepository $subjects,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $subjects = [];

        foreach ($this->subjects->findEnabled() as $subject) {
            $subjects[$subject->getId()] = (string) $subject->translate()?->getName();
        }

        if ($options['guest']) {
            $builder
                ->add('name', TextType::class, [
                    'label' => 'contact.form.name',
                    'attr' => [
                        'maxlength' => self::NAME_MAX_LENGTH,
                        'autocomplete' => 'name',
                    ],
                    'constraints' => [
                        new NotBlank('contact.name'),
                        new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'admin.too_long'),
                    ],
                ])
                ->add('email', EmailType::class, [
                    'label' => 'contact.form.email',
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

        if ($subjects !== []) {
            $builder->add('topic', ChoiceType::class, [
                'label' => 'contact.form.subject',
                'choices' => array_keys($subjects),
                'choice_label' => static fn (int $id): string => $subjects[$id],
                'placeholder' => 'contact.form.subject_placeholder',
                'invalid_message' => 'contact.subject',
                'constraints' => [
                    new NotBlank('contact.subject'),
                ],
            ]);
            $builder->add('detail', TextType::class, [
                'label' => 'contact.form.detail',
                'required' => false,
                'attr' => [
                    'maxlength' => self::DETAIL_MAX_LENGTH,
                    'aria-required' => 'true',
                ],
                'constraints' => [
                    new Length(max: self::DETAIL_MAX_LENGTH, maxMessage: 'admin.too_long'),
                ],
            ]);
        }

        $builder
            ->add('message', TextareaType::class, [
                'label' => 'contact.form.message',
                'attr' => [
                    'rows' => 6,
                    'maxlength' => self::MESSAGE_MAX_LENGTH,
                ],
                'constraints' => [
                    new NotBlank('contact.message'),
                    new Length(max: self::MESSAGE_MAX_LENGTH, maxMessage: 'admin.too_long'),
                ],
            ])
            ->add('subject', TextType::class, [
                'label' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'contact',
            'label' => false,
            'guest' => true,
        ];
    }
}
