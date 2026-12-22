<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\EventReservation;
use App\Wallet\TikoFormatter;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class ReservationPriceViewHelper implements ViewFilterInterface
{
    public function __construct(
        private MoneyViewHelper $money,
        private TikoFormatter $tikos,
    ) {
    }

    public function getName(): string
    {
        return 'reservation_price';
    }

    public function __invoke(EventReservation $reservation, ?int $amount = null): string
    {
        $amount ??= $reservation->getTotal();

        return $amount > 0 && $reservation->isPaidInTikos()
            ? $this->tikos->format($reservation->getTikoShare($amount))
            : ($this->money)($amount, $reservation->getCurrency(), free: true);
    }
}
