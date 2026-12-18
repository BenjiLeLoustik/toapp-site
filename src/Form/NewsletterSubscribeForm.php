<?php

declare(strict_types=1);

namespace App\Form;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\EmailType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Email;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;

class NewsletterSubscribeForm extends AbstractForm
{
    public const EMAIL_MAX_LENGTH = 180;

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'home.newsletter.label',
                'constraints' => [
                    new NotBlank('event_report.email'),
                    new Email('event_report.email'),
                    new Length(max: self::EMAIL_MAX_LENGTH, maxMessage: 'event_report.email'),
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
            'csrf_token_id' => 'newsletter_subscribe',
            'label' => false,
        ];
    }
}
