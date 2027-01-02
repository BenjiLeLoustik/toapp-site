<?php

declare(strict_types=1);

namespace App\Notification;

use App\Entity\User;
use App\Entity\UserNotification;
use App\Icon\Enum\Icon;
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
        'new_reservation' => Icon::Ticket,
        'new_request' => Icon::Hourglass,
        'reservation_cancelled' => Icon::TicketX,
        'participant_removed' => Icon::UserMinus,
        'reservation_refused' => Icon::CircleX,
        'new_review' => Icon::Star,
        'event_cancelled' => Icon::CalendarX,
        'event_cancelled_by_team' => Icon::CalendarX,
        'event_updated' => Icon::CalendarClock,
        'event_reminder' => Icon::AlarmClock,
        'invitation' => Icon::MailOpen,
        'team_invitation' => Icon::Users,
        'organizer_message' => Icon::MessageCircle,
        'reservation_cancelled_by_team' => Icon::TicketX,
        'review_request' => Icon::Star,
        'task_assigned' => Icon::ListTodo,
        'task_comment' => Icon::MessageSquareText,
        'followed_event' => Icon::CalendarPlus,
        'event_alert' => Icon::BellRing,
        'waitlist_available' => Icon::BellRing,
        'memory_post' => Icon::Images,
        'memory_comment' => Icon::MessageCircle,
        'memory_mention' => Icon::AtSign,
        'memory_reaction' => Icon::Heart,
        'memory_comment_reaction' => Icon::Heart,
        'establishment_approved' => Icon::BadgeCheck,
        'establishment_rejected' => Icon::CircleX,
        'establishment_suspended' => Icon::Ban,
        'provider_approved' => Icon::BadgeCheck,
        'provider_rejected' => Icon::CircleX,
        'provider_suspended' => Icon::Ban,
        'provider_invitation' => Icon::BriefcaseBusiness,
        'service_request_received' => Icon::Handshake,
        'service_request_message' => Icon::MessageCircle,
        'service_request_offer' => Icon::HandCoins,
        'service_request_confirmed' => Icon::CircleCheck,
        'new_provider_review' => Icon::Star,
        'provider_review_reply' => Icon::Reply,
        'provider_review_request' => Icon::Star,
        'service_request_accepted' => Icon::CircleCheck,
        'service_request_refused' => Icon::CircleX,
        'service_request_withdrawn' => Icon::Undo2,
        'service_request_cancelled' => Icon::Ban,
        'service_request_cancelled_by_team' => Icon::Ban,
        'service_request_event_cancelled' => Icon::CalendarX,
        'service_request_event_changed' => Icon::CalendarClock,
        'service_request_reopened' => Icon::RotateCcw,
        'service_request_account_closed' => Icon::UserX,
        'wallet_credited' => Icon::Wallet,
        'wallet_debited' => Icon::Wallet,
        'wallet_topup' => Icon::CreditCard,
        'wallet_reversed' => Icon::RotateCcw,
        'wallet_restored' => Icon::Undo2,
        'wallet_refunded' => Icon::Undo2,
        'wallet_sale' => Icon::HandCoins,
        'store_order_placed' => Icon::ShoppingCart,
        'store_order_preparing' => Icon::Package,
        'store_order_shipped' => Icon::Truck,
        'store_order_tracking' => Icon::Truck,
        'store_order_content' => Icon::Download,
        'store_order_delivered' => Icon::CircleCheck,
        'store_order_cancelled' => Icon::Undo2,
        'membership_renewed' => Icon::Crown,
        'membership_unfunded' => Icon::Wallet,
        'membership_ended' => Icon::Crown,
        'withdrawal_sent' => Icon::Landmark,
        'withdrawal_refused' => Icon::CircleX,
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

    public function icon(UserNotification $notification): Icon
    {
        return self::ICONS[$notification->getType()] ?? Icon::Bell;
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
