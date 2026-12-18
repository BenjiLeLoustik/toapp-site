<?php

namespace App\Helper\View;

use App\Entity\WebsiteCurrency;
use App\Helper\MoneyHelper;
use App\Service\FormatContext;
use App\Website\WebsiteContext;
use NeoPHP\Component\View\Contract\ViewFilterInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class MoneyViewHelper implements ViewFilterInterface
{
    private const DOMAIN = 'money';

    public function __construct(
        private WebsiteContext $website,
        private FormatContext $context,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function getName(): string
    {
        return 'money';
    }

    public function __invoke(
        ?int $minor,
        WebsiteCurrency|string|null $currency = null,
        bool $free = false,
        bool $trim = false,
        ?string $locale = null,
    ): string {
        if ($minor === null) {
            return '';
        }

        $locale ??= $this->context->locale();

        if ($minor === 0 && $free) {
            return $this->translator->translate('free', [], self::DOMAIN, $locale);
        }

        $currency = is_string($currency)
            ? ($this->website->findCurrency($currency) ?? $currency)
            : ($currency ?? $this->website->currency());

        if ($currency === null) {
            return MoneyHelper::fromMinor($minor, 2);
        }

        if (is_string($currency)) {
            return MoneyHelper::format($minor, $currency, 2, $locale, null, $trim);
        }

        return MoneyHelper::format(
            $minor,
            $currency->getCode(),
            $currency->getDecimals(),
            $locale,
            $currency->getSymbol(),
            $trim
        );
    }
}