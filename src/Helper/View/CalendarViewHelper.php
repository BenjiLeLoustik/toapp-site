<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\Event;
use App\Entity\User;
use App\Event\Calendar\EventCalendar;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class CalendarViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private EventCalendar $calendar,
        private SecurityManagerInterface $security,
    ) {
    }

    public function getName(): string
    {
        return 'calendar_links';
    }

    public function __invoke(Event $event): array
    {
        $user = $this->security->getUser();

        return $this->calendar->links($event, $user instanceof User ? $user : null);
    }
}
