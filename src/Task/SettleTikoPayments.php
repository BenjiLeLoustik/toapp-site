<?php

declare(strict_types=1);

namespace App\Task;

use App\Reservation\ReservationPayments;
use NeoPHP\Package\Scheduler\Attribute\AsScheduledTask;

#[AsScheduledTask(
    cron: '*/10 * * * *',
    name: 'event:tiko-payments',
    withoutOverlapping: true,
    overlapTtl: 60,
    description: 'Refund the cancelled reservations and pay the organizers of finished events in Tikos',
)]
class SettleTikoPayments
{
    public function __construct(
        private ReservationPayments $payments,
    ) {
    }

    public function __invoke(): void
    {
        $this->payments->settleAll();
    }
}
