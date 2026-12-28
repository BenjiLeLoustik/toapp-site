<?php

declare(strict_types=1);

namespace App\Pwa;

use App\Entity\User;
use App\Website\WebsiteContext;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Notifier\Model\Notification;
use NeoPHP\Package\Notifier\NotifierManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class PushSender
{
    private const CHANNEL = 'push';

    private const ICON_SIZE = 192;

    private array $queue = [];

    private bool $registered = false;

    public function __construct(
        private NotifierManagerInterface $notifier,
        private PushDevices $devices,
        private TranslationManagerInterface $translator,
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
    ) {
    }

    public function queue(array $users, string $type, array $parameters, ?string $url): void
    {
        if ($users === [] || $this->devices->publicKey() === null) {
            return;
        }

        $this->queue[] = [
            $this->notification($this->translator->translate('email.notification.' . $type . '.subject', $parameters), $url),
            array_map($this->devices->recipient(...), $users),
        ];

        if (!$this->registered) {
            $this->registered = true;
            register_shutdown_function($this->flush(...));
        }
    }

    public function welcome(User $user): void
    {
        $this->notifier->send(
            $this->notification($this->translator->translate('settings.push.welcome'), $this->routing->generate('settings_notifications')),
            $this->devices->recipient($user),
        );
    }

    private function flush(): void
    {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        ignore_user_abort(true);

        while ($this->queue !== []) {
            [$notification, $recipients] = array_shift($this->queue);
            $this->notifier->send($notification, $recipients);
        }
    }

    private function notification(string $text, ?string $url): Notification
    {
        return (new Notification($this->website->name(), $text, $url, null, [
            'icon' => $this->routing->generate('pwa_icon', ['size' => self::ICON_SIZE]),
        ]))->channels(self::CHANNEL)->importance(Notification::IMPORTANCE_HIGH);
    }
}
