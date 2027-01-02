<?php

declare(strict_types=1);

namespace App\Form\Settings;

use App\Alert\Enum\AlertDays;
use App\Alert\Enum\AlertFrequency;
use App\Event\Search\SearchChoices;
use App\Website\Period\Enum\Period;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\DateType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Component\Validator\Constraint\Length;
use NeoPHP\Component\Validator\Constraint\NotBlank;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EventAlertForm extends AbstractForm
{
    private const NAME_MAX_LENGTH = 80;

    private const KEYWORDS_MAX_LENGTH = 100;

    public function __construct(
        private SearchChoices $choices,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'alert.fields.name',
                'attr' => [
                    'maxlength' => self::NAME_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('alert.fields.name_placeholder'),
                ],
                'constraints' => [
                    new NotBlank('alert.name_blank'),
                    new Length(max: self::NAME_MAX_LENGTH, maxMessage: 'alert.name_long'),
                ],
            ])
            ->add('keywords', TextType::class, [
                'label' => 'alert.fields.keywords',
                'required' => false,
                'attr' => [
                    'maxlength' => self::KEYWORDS_MAX_LENGTH,
                    'placeholder' => $this->translator->translate('alert.fields.keywords_placeholder'),
                ],
                'constraints' => [
                    new Length(max: self::KEYWORDS_MAX_LENGTH, maxMessage: 'alert.keywords_long'),
                ],
            ])
            ->add('categories', ChoiceType::class, [
                'label' => 'alert.fields.categories',
                'required' => false,
                'choices' => $this->choices->categories(),
                'multiple' => true,
                'expanded' => true,
                'translation_domain' => false,
            ])
            ->add('locality', HiddenType::class, [
                'label' => 'event.create.fields.city',
                'required' => false,
            ])
            ->add('radius', ChoiceType::class, [
                'label' => $this->translator->translate('event.search.radius'),
                'choices' => $this->choices->radii(),
                'translation_domain' => false,
            ])
            ->add('days', ChoiceType::class, [
                'label' => 'alert.fields.days',
                'choices' => $this->cases(AlertDays::cases()),
            ])
            ->add('moment', ChoiceType::class, [
                'label' => 'alert.fields.moment',
                'required' => false,
                'choices' => ['alert.moment.day' => Period::Day->value, 'alert.moment.night' => Period::Night->value],
                'placeholder' => 'alert.moment.any',
            ])
            ->add('startsOn', DateType::class, [
                'label' => 'alert.fields.starts_on',
                'required' => false,
            ])
            ->add('endsOn', DateType::class, [
                'label' => 'alert.fields.ends_on',
                'required' => false,
            ])
            ->add('price', ChoiceType::class, [
                'label' => $this->translator->translate('event.search.price'),
                'required' => false,
                'choices' => $this->choices->prices(),
                'placeholder' => $this->translator->translate('event.search.any_price'),
                'translation_domain' => false,
            ])
            ->add('frequency', ChoiceType::class, [
                'label' => 'alert.fields.frequency',
                'choices' => $this->cases(AlertFrequency::cases()),
                'expanded' => true,
            ]);
    }

    private function cases(array $cases): array
    {
        $choices = [];

        foreach ($cases as $case) {
            $choices[$case->label()] = $case->value;
        }

        return $choices;
    }
}
