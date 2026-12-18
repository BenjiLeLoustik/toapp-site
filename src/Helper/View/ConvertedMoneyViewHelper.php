<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Helper\MoneyHelper;
use App\Service\FormatContext;
use App\Website\CurrencyConverter;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class ConvertedMoneyViewHelper implements ViewFilterInterface
{
    private const PREFIX = "≈\u{00A0}";

    public function __construct(
        private CurrencyConverter $converter,
        private FormatContext $format,
    ) {
    }

    public function getName(): string
    {
        return 'converted_money';
    }

    public function __invoke(?int $minor, string $currency): string
    {
        $amount = $minor === null ? null : $this->converter->approximate($minor, $currency);
        $target = $this->format->currency();

        if ($amount === null || $target === null) {
            return '';
        }

        return self::PREFIX . MoneyHelper::format(
            $amount['amount'],
            $target->getCode(),
            $target->getDecimals(),
            $this->format->locale(),
            $target->getSymbol(),
        );
    }
}
