<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Event\Search\EventDate;
use App\Event\Search\SearchChoices;
use App\User\UserLocation;
use NeoPHP\Component\Form\Contract\AbstractForm;
use NeoPHP\Component\Form\Model\FormBuilder;
use NeoPHP\Component\Form\Type\ChoiceType;
use NeoPHP\Component\Form\Type\HiddenType;
use NeoPHP\Component\Form\Type\TextType;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EventSearchForm extends AbstractForm
{
    private const QUERY_MAX_LENGTH = 100;

    public function __construct(
        private TranslationManagerInterface $translator,
        private SearchChoices $choices,
        private UserLocation $location,
    ) {
    }

    public function buildForm(FormBuilder $builder, array $options): void
    {
        $builder
            ->add('q', TextType::class, [
                'label' => 'event.search.query',
                'required' => false,
                'attr' => [
                    'type' => 'search',
                    'maxlength' => self::QUERY_MAX_LENGTH,
                    'autocomplete' => 'off',
                ],
            ])
            ->add('locality', HiddenType::class, [
                'label' => 'event.create.fields.city',
                'required' => false,
            ]);

        $this->translatedChoice($builder, 'country', $this->location->countries(), 'event.search.any_country');
        $this->translatedChoice($builder, 'radius', $this->choices->radii(), null);
        $this->choice($builder, 'date', $this->dates(), 'event.search.any_date');
        $this->translatedChoice($builder, 'category', $this->choices->categories(), 'event.search.any_category');
        $this->translatedChoice($builder, 'price', $this->choices->prices(), 'event.search.any_price');
    }

    public function configureOptions(): array
    {
        return [
            'method' => 'GET',
            'csrf_protection' => false,
            'allow_extra_fields' => true,
        ];
    }

    private function choice(FormBuilder $builder, string $name, array $choices, ?string $placeholder): void
    {
        $builder->add($name, ChoiceType::class, [
            'label' => 'event.search.' . $name,
            'required' => false,
            'choices' => $choices,
            'placeholder' => $placeholder,
        ]);
    }

    private function translatedChoice(FormBuilder $builder, string $name, array $choices, ?string $placeholder): void
    {
        $builder->add($name, ChoiceType::class, [
            'label' => $this->translator->translate('event.search.' . $name),
            'required' => false,
            'choices' => $choices,
            'placeholder' => $placeholder === null ? null : $this->translator->translate($placeholder),
            'translation_domain' => false,
        ]);
    }

    private function dates(): array
    {
        $choices = [];

        foreach (EventDate::cases() as $date) {
            $choices[$date->label()] = $date->value;
        }

        return $choices;
    }
}
