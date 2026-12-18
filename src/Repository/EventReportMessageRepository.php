<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EventReportMessage;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class EventReportMessageRepository extends AbstractRepository
{
    protected string $entityClass = EventReportMessage::class;
}
