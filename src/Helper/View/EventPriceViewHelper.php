<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\Event;
use App\Event\Enum\EventPayment;
use App\Wallet\TikoConverter;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class EventPriceViewHelper implements ViewFilterInterface
{
    public function __construct(
        private MoneyViewHelper $money,
        private ConvertedMoneyViewHelper $converted,
        private TikoConverter $converter,
        private TikoFormatter $tikos,
    ) {
    }

    public function getName(): string
    {
        return 'event_price';
    }

    public function __invoke(int $amount, Event $event): string
    {
        $currency = $event->getCurrency();

        if ($amount === 0) {
            return ($this->money)($amount, $currency, free: true);
        }

        $tikos = $event->getPayment()->acceptsTikos() ? $this->converter->convert($amount, $currency) : null;

        if ($tikos !== null && $event->getPayment() === EventPayment::Tiko) {
            return $this->tikos->format($tikos);
        }

        $price = ($this->converted)($amount, $currency) ?: ($this->money)($amount, $currency);

        return $tikos === null ? $price : sprintf('%s (%s)', $price, $this->tikos->format($tikos));
    }
}
