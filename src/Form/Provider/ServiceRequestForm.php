<?php

declare(strict_types=1);

namespace App\Form\Provider;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\TextareaType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ServiceRequestForm extends AbstractForm
{
    public const MESSAGE_MIN_LENGTH = 20;

    public const MESSAGE_MAX_LENGTH = 2000;

    public function __construct(
        private TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('event', ChoiceType::class, [
                'label' => $this->translator->translate('service_request.fields.event'),
                'choices' => $options['events'],
                'translation_domain' => false,
                'constraints' => [
                    new NotBlank('service_request.event.blank'),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label' => $this->translator->translate('service_request.fields.category'),
                'choices' => $options['categories'],
                'translation_domain' => false,
                'constraints' => [
                    new NotBlank('service_request.category.blank'),
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'service_request.fields.message',
                'help' => 'service_request.fields.message_help',
                'attr' => [
                    'rows' => 7,
                    'maxlength' => self::MESSAGE_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('service_request.fields.message_placeholder'),
                ],
                'constraints' => [
                    new NotBlank('service_request.message.blank'),
                    new Length(
                        min: self::MESSAGE_MIN_LENGTH,
                        max: self::MESSAGE_MAX_LENGTH,
                        minMessage: 'service_request.message.too_short',
                        maxMessage: 'service_request.message.too_long',
                    ),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'service_request',
            'events' => [],
            'categories' => [],
        ];
    }
}
