<?php

declare(strict_types=1);

namespace App\Notification;

use App\Entity\User;
use App\Entity\UserNotification;
use App\Pwa\PushSender;
use App\Repository\UserNotificationRepository;
use App\Shared\Exception\NotFoundException;
use Stringable;

class NotificationInbox
{
    public const PAGE_SIZE = 50;

    private const MENU_SIZE = 6;

    private const IGNORED = ['password_reset', 'email_changed'];

    private const ICONS = [
        'new_reservation' => 'ticket',
        'new_request' => 'hourglass',
        'reservation_cancelled' => 'ticket-x',
        'participant_removed' => 'user-minus',
        'reservation_refused' => 'circle-x',
        'new_review' => 'star',
        'event_cancelled' => 'calendar-x',
        'event_cancelled_by_team' => 'calendar-x',
        'event_updated' => 'calendar-clock',
        'event_reminder' => 'alarm-clock',
        'invitation' => 'mail-open',
        'team_invitation' => 'users',
        'organizer_message' => 'message-circle',
        'reservation_cancelled_by_team' => 'ticket-x',
        'review_request' => 'star',
        'task_assigned' => 'list-todo',
        'task_comment' => 'message-square-text',
        'followed_event' => 'calendar-plus',
        'waitlist_available' => 'bell-ring',
        'memory_post' => 'images',
        'memory_comment' => 'message-circle',
        'memory_mention' => 'at-sign',
        'memory_reaction' => 'heart',
        'memory_comment_reaction' => 'heart',
        'establishment_approved' => 'badge-check',
        'establishment_rejected' => 'circle-x',
        'establishment_suspended' => 'ban',
        'provider_approved' => 'badge-check',
        'provider_rejected' => 'circle-x',
        'provider_suspended' => 'ban',
        'provider_invitation' => 'briefcase-business',
        'service_request_received' => 'handshake',
        'service_request_message' => 'message-circle',
        'service_request_offer' => 'hand-coins',
        'service_request_confirmed' => 'circle-check',
        'new_provider_review' => 'star',
        'provider_review_reply' => 'reply',
        'provider_review_request' => 'star',
        'service_request_accepted' => 'circle-check',
        'service_request_refused' => 'circle-x',
        'service_request_withdrawn' => 'undo-2',
        'service_request_cancelled' => 'ban',
        'service_request_cancelled_by_team' => 'ban',
        'service_request_event_cancelled' => 'calendar-x',
        'service_request_event_changed' => 'calendar-clock',
        'service_request_reopened' => 'rotate-ccw',
        'service_request_account_closed' => 'user-x',
        'wallet_credited' => 'wallet',
        'wallet_debited' => 'wallet',
        'wallet_topup' => 'credit-card',
        'wallet_reversed' => 'rotate-ccw',
        'wallet_restored' => 'undo-2',
        'wallet_refunded' => 'undo-2',
        'wallet_sale' => 'hand-coins',
        'withdrawal_sent' => 'landmark',
        'withdrawal_refused' => 'circle-x',
    ];

    private array $unread = [];

    public function __construct(
        private UserNotificationRepository $notifications,
        private PushSender $push,
    ) {
    }

    public function record(User $user, string $type, array $parameters, ?string $url, bool $push = true): void
    {
        if ($user->getId() === null || in_array($type, self::IGNORED, true)) {
            return;
        }

        $values = $this->values($parameters);
        $path = $this->path($url);
        $this->notifications->save(new UserNotification($user, $type, $values, $path), true);
        unset($this->unread[$user->getId()]);

        if ($push) {
            $this->push->queue([$user], $type, $values, $path);
        }
    }

    public function recordMany(array $users, string $type, array $parameters, ?string $url): void
    {
        $values = $this->values($parameters);
        $path = $this->path($url);
        $recipients = [];

        foreach ($users as $user) {
            if (!$user instanceof User || $user->getId() === null) {
                continue;
            }

            $this->notifications->save(new UserNotification($user, $type, $values, $path));
            unset($this->unread[$user->getId()]);
            $recipients[] = $user;
        }

        if ($recipients !== []) {
            $this->notifications->getOrm()->flush();
            $this->push->queue($recipients, $type, $values, $path);
        }
    }

    public function menu(User $user): array
    {
        return [
            'unread' => $this->unread($user),
            'items' => $this->notifications->findLatest($user, self::MENU_SIZE),
        ];
    }

    public function latest(User $user): array
    {
        return $this->notifications->findLatest($user, self::PAGE_SIZE);
    }

    public function unread(User $user): int
    {
        return $this->unread[$user->getId()] ??= $this->notifications->countUnread($user);
    }

    public function open(User $user, int $id): ?string
    {
        $notification = $this->notifications->findOneForUser($id, $user) ?? throw new NotFoundException('notification.not_found');
        $this->notifications->save($notification->markRead(), true);

        return $notification->getUrl();
    }

    public function readAll(User $user): void
    {
        $this->notifications->markAllRead($user);
        unset($this->unread[$user->getId()]);
    }

    public function icon(UserNotification $notification): string
    {
        return self::ICONS[$notification->getType()] ?? 'bell';
    }

    private function values(array $parameters): array
    {
        $values = [];

        foreach ($parameters as $name => $value) {
            if (is_scalar($value) || $value instanceof Stringable) {
                $values[(string) $name] = is_string($value) || $value instanceof Stringable ? (string) $value : $value;
            }
        }

        return $values;
    }

    private function path(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return ($path === '' ? '/' : $path) . (is_string($query) && $query !== '' ? '?' . $query : '');
    }
}
