<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EventTicket;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventTicketRepository extends AbstractRepository
{
    protected string $entityClass = EventTicket::class;
}
