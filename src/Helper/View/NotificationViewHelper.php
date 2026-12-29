<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\User;
use App\Entity\UserNotification;
use App\Icon\Enum\Icon;
use App\Notification\NotificationInbox;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class NotificationViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private NotificationInbox $inbox,
        private SecurityManagerInterface $security,
    ) {
    }

    public function getName(): string
    {
        return 'notifications';
    }

    public function __invoke(?UserNotification $notification = null): array|Icon
    {
        if ($notification !== null) {
            return $this->inbox->icon($notification);
        }

        $user = $this->security->getUser();

        return $user instanceof User ? $this->inbox->menu($user) : ['unread' => 0, 'items' => []];
    }
}
