<?php

declare(strict_types=1);

namespace App\Form\Event;

use App\Entity\Event;
use App\Event\Search\EventDate;
use App\Event\Search\EventPrice;
use App\Event\Search\SearchRadius;
use App\Repository\CategoryRepository;
use App\Service\FormatContext;
use App\User\UserLocation;
use App\Website\Currencies;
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
        private CategoryRepository $categories,
        private FormatContext $format,
        private TranslationManagerInterface $translator,
        private SearchRadius $radius,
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
        $this->translatedChoice($builder, 'radius', $this->radii(), null);
        $this->choice($builder, 'date', $this->dates(), 'event.search.any_date');
        $this->translatedChoice($builder, 'category', $this->categoryChoices(), 'event.search.any_category');
        $this->translatedChoice($builder, 'price', $this->prices(), 'event.search.any_price');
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

    private function radii(): array
    {
        $choices = [];

        foreach ($this->radius->values() as $radius) {
            $choices[$this->translator->translate('event.search.around', ['distance' => $this->radius->label($radius)])] = (string) $radius;
        }

        return $choices;
    }

    private function dates(): array
    {
        $choices = [];

        foreach (EventDate::cases() as $date) {
            $choices[$date->label()] = $date->value;
        }

        return $choices;
    }

    private function categoryChoices(): array
    {
        $choices = [];

        foreach ($this->categories->findEnabled() as $category) {
            $choices[(string) $category->translate()->getName()] = (string) $category->getId();
        }

        return $choices;
    }

    private function prices(): array
    {
        $choices = [];
        $currency = $this->format->currency();
        $symbol = $currency?->getSymbol() ?? Currencies::icon($currency?->getCode() ?? Event::DEFAULT_CURRENCY, $this->format->locale());

        foreach (EventPrice::cases() as $price) {
            $label = $price === EventPrice::Free
                ? $this->translator->translate('event.search.free')
                : $this->translator->translate('event.search.under', [
                    'price' => (int) $price->limit() . "\u{00A0}" . $symbol,
                ]);
            $choices[$label] = $price->value;
        }

        return $choices;
    }
}
