<?php

declare(strict_types=1);

namespace App\Form\Establishment;

use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\CollectionType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Count;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EstablishmentHoursForm extends AbstractForm
{
    public const MAX_SLOTS = 21;

    public const NOTE_MAX_LENGTH = 255;

    public function __construct(
        protected TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('hours', CollectionType::class, [
                'label' => false,
                'entry_type' => EstablishmentHourForm::class,
                'allow_add' => true,
                'allow_delete' => true,
                'required' => false,
                'constraints' => [
                    new Count(max: self::MAX_SLOTS, maxMessage: 'establishment.hours.too_many'),
                ],
            ])
            ->add('hoursNote', TextType::class, [
                'label' => 'establishment.fields.hours_note',
                'help' => 'establishment.fields.hours_note_help',
                'required' => false,
                'attr' => [
                    'maxlength' => self::NOTE_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('establishment.fields.hours_note_placeholder'),
                ],
                'constraints' => [
                    new Length(max: self::NOTE_MAX_LENGTH, maxMessage: 'establishment.text.too_long'),
                ],
            ]);
    }

    public function configureOptions(): array
    {
        return [
            'csrf_token_id' => 'establishment_hours',
        ];
    }
}
