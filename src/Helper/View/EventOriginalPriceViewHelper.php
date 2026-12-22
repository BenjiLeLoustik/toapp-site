<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\Event;
use App\Event\Enum\EventPayment;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class EventOriginalPriceViewHelper implements ViewFilterInterface
{
    public function __construct(
        private MoneyViewHelper $money,
        private ConvertedMoneyViewHelper $converted,
    ) {
    }

    public function getName(): string
    {
        return 'event_original_price';
    }

    public function __invoke(int $amount, Event $event): string
    {
        $shown = $event->getPayment() !== EventPayment::Tiko && ($this->converted)($amount, $event->getCurrency()) !== '';

        return $shown ? ($this->money)($amount, $event->getCurrency()) : '';
    }
}
