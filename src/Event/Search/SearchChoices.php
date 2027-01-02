<?php

declare(strict_types=1);

namespace App\Event\Search;

use App\Entity\Event;
use App\Repository\CategoryRepository;
use App\Service\FormatContext;
use App\Website\Currencies;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class SearchChoices
{
    public function __construct(
        private CategoryRepository $categories,
        private FormatContext $format,
        private SearchRadius $radius,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function radii(): array
    {
        $choices = [];

        foreach ($this->radius->values() as $radius) {
            $choices[$this->translator->translate('event.search.around', ['distance' => $this->radius->label($radius)])] = (string) $radius;
        }

        return $choices;
    }

    public function categories(): array
    {
        $choices = [];

        foreach ($this->categories->findEnabled() as $category) {
            $choices[(string) $category->translate()->getName()] = (string) $category->getId();
        }

        return $choices;
    }

    public function prices(): array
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
