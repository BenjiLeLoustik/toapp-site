<?php

declare(strict_types=1);

namespace App\Wallet;

use App\Entity\Event;
use App\Helper\MoneyHelper;
use App\Website\WebsiteContext;

class TikoConverter
{
    private const DEFAULT_DECIMALS = 2;

    public function __construct(
        private WebsiteContext $website,
    ) {
    }

    public function convert(int $amount, string $currency): ?int
    {
        $source = $this->website->findCurrency($currency);

        if ($currency === TikoFormatter::VALUE_CURRENCY) {
            return MoneyHelper::toMinor(MoneyHelper::fromMinor($amount, $source?->getDecimals() ?? self::DEFAULT_DECIMALS), TikoFormatter::DECIMALS);
        }

        $target = $this->website->findCurrency(TikoFormatter::VALUE_CURRENCY);

        if ($source === null || $target === null || (float) $source->getRate() <= 0.0 || (float) $target->getRate() <= 0.0) {
            return null;
        }

        $value = (float) MoneyHelper::fromMinor($amount, $source->getDecimals()) * (float) $target->getRate() / (float) $source->getRate();
        $tikos = MoneyHelper::toMinor(round($value, TikoFormatter::DECIMALS), TikoFormatter::DECIMALS);

        return $amount > 0 ? max(1, $tikos) : $tikos;
    }

    public function accepts(Event $event): bool
    {
        return $event->getPayment()->acceptsTikos() && $this->convert(TikoFormatter::VALUE, $event->getCurrency()) !== null;
    }
}
