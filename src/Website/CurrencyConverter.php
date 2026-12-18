<?php

declare(strict_types=1);

namespace App\Website;

use App\Helper\MoneyHelper;
use App\Service\FormatContext;

class CurrencyConverter
{
    public function __construct(
        private WebsiteContext $website,
        private FormatContext $format,
    ) {
    }

    public function approximate(int $amount, string $from): ?array
    {
        $source = $this->website->findCurrency($from);
        $conversion = $this->conversion($from);

        if ($amount === 0 || $source === null || $conversion === null) {
            return null;
        }

        $value = (float) MoneyHelper::fromMinor($amount, $source->getDecimals()) * $conversion['rate'];

        return [
            'amount' => MoneyHelper::toMinor(round($value, $conversion['decimals']), $conversion['decimals']),
            'currency' => $conversion['currency'],
        ];
    }

    public function conversion(string $from): ?array
    {
        $source = $this->website->findCurrency($from);
        $target = $this->format->currency();

        if ($source === null || $target === null || $source->getCode() === $target->getCode() || (float) $source->getRate() <= 0.0) {
            return null;
        }

        return [
            'currency' => $target->getCode(),
            'decimals' => $target->getDecimals(),
            'rate' => (float) $target->getRate() / (float) $source->getRate(),
        ];
    }
}
