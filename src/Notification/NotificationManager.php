<?php

declare(strict_types=1);

namespace App\Notification;

use App\Entity\AdminTask;
use App\Entity\ContactMessage;
use App\Entity\Establishment;
use App\Entity\EstablishmentReview;
use App\Entity\Event;
use App\Entity\EventAlert;
use App\Entity\EventCollaborator;
use App\Entity\EventInvitation;
use App\Entity\EventReport;
use App\Entity\EventReservation;
use App\Entity\EventWaitlist;
use App\Entity\Membership;
use App\Entity\MembershipPlan;
use App\Entity\Provider;
use App\Entity\ProviderReview;
use App\Entity\ServiceRequest;
use App\Entity\StoreOrder;
use App\Entity\StoreOrderItem;
use App\Entity\TikoPurchase;
use App\Entity\TikoWithdrawal;
use App\Entity\User;
use App\Entity\UserReport;
use App\Entity\WalletTransaction;
use App\Event\Report\Enum\ReportParty;
use App\Event\Team\EventTeam;
use App\Helper\GeoHelper;
use App\Helper\MoneyHelper;
use App\Mailer\AppMailer;
use App\Notification\Enum\NotificationType;
use App\Provider\Request\Enum\ServiceRequestParty;
use App\Repository\EventReservationRepository;
use App\Review\TrustScore;
use App\Service\FormatContext;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\TikoFormatter;
use App\Website\WebsiteContext;
use Closure;
use DateTimeImmutable;
use NeoPHP\Component\Mailer\Exception\MailerException;
use NeoPHP\Component\Mailer\Mime\Address;
use NeoPHP\Component\Mailer\Mime\Email;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Component\View\ViewManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class NotificationManager
{
    private const ALERT_EVENTS = 8;

    private const EVENT_CANCELLED = 'event_cancelled';

    private const EVENT_CANCELLED_BY_TEAM = 'event_cancelled_by_team';

    public function __construct(
        private EventReservationRepository $reservations,
        private AppMailer $mailer,
        private ViewManagerInterface $view,
        private TranslationManagerInterface $translator,
        private RoutingManagerInterface $routing,
        private FormatContext $format,
        private WebsiteContext $website,
        private TrustScore $trust,
        private NotificationInbox $inbox,
        private TikoFormatter $tikos,
        private EventTeam $team,
    ) {
    }

    public function reservationReceived(EventReservation $reservation): void
    {
        $this->notifyOrganizer(
            $reservation,
            NotificationType::NewReservation,
            $reservation->isConfirmed() ? 'new_reservation' : 'new_request',
            ['trust' => fn (): string => $this->trust->describe($reservation->getUser())],
        );
    }

    public function reservationCancelled(EventReservation $reservation): void
    {
        $this->notifyOrganizer($reservation, NotificationType::ReservationCancelled, 'reservation_cancelled');
    }

    public function participantRemoved(EventReservation $reservation, string $participant): void
    {
        $this->notifyOrganizer($reservation, NotificationType::ReservationCancelled, 'participant_removed', [
            'participant' => $participant,
        ]);
    }

    public function reservationRefused(EventReservation $reservation): void
    {
        $this->notify(
            $reservation->getUser(),
            NotificationType::ReservationRefused,
            'reservation_refused',
            ['event' => $reservation->getEvent()->getTitle()],
            $this->routing->generate('reservation_show', ['reference' => $reservation->getReference()], true),
        );
    }

    public function reviewReceived(User $target, User $author): void
    {
        $this->notify(
            $target,
            NotificationType::NewReview,
            'new_review',
            ['author' => $author->getFullName()],
            $this->routing->generate('profile_show', ['publicId' => $target->getPublicId()], true),
        );
    }

    public function establishmentReviewReceived(EstablishmentReview $review): void
    {
        $establishment = $review->getEstablishment();
        $owner = $establishment->getOwner();

        if ($owner === null) {
            return;
        }

        $this->notify(
            $owner,
            NotificationType::NewReview,
            'new_establishment_review',
            ['author' => $review->getAuthor()->getFullName(), 'name' => $establishment->getName(), 'rating' => $review->getRating()],
            $this->routing->generate('establishment_show', ['slug' => $establishment->getSlug()], true) . '#place-review-' . $review->getId(),
        );
    }

    public function establishmentReviewReplied(EstablishmentReview $review): void
    {
        $establishment = $review->getEstablishment();

        $this->notify(
            $review->getAuthor(),
            NotificationType::NewReview,
            'establishment_review_reply',
            ['name' => $establishment->getName()],
            $this->routing->generate('establishment_show', ['slug' => $establishment->getSlug()], true) . '#place-review-' . $review->getId(),
        );
    }

    public function reviewRequested(EventReservation $reservation): void
    {
        $event = $reservation->getEvent();

        $this->notify(
            $reservation->getUser(),
            NotificationType::ReviewRequest,
            'review_request',
            [
                'event' => $event->getTitle(),
                'name' => fn (): string => $event->getOrganizer()?->getFullName() ?: $this->translator->translate('event.organizer_fallback'),
            ],
            $this->routing->generate('event_review_index', ['slug' => $event->getSlug()], true),
        );
    }

    public function followedEventPublished(Event $event, User $follower): void
    {
        $this->notify(
            $follower,
            NotificationType::FollowedEvent,
            'followed_event',
            [
                'event' => $event->getTitle(),
                'name' => fn (): string => $event->getOrganizer()?->getFullName() ?: $this->translator->translate('event.organizer_fallback'),
                'date' => fn (): string => $this->format->format($event->getStartsAt(), 'full', 'short'),
                'city' => $event->getCityName(),
            ],
            $this->routing->generate('event_show', ['slug' => $event->getSlug()], true),
        );
    }

    public function alertMatched(EventAlert $alert, array $events, array $query): void
    {
        $count = count($events);

        $this->notify(
            $alert->getUser(),
            NotificationType::EventAlert,
            'event_alert',
            [
                'count' => $count,
                'alert' => $alert->getName(),
                'event' => (string) $events[0]['title'],
                'more' => max(0, $count - self::ALERT_EVENTS),
                'events' => fn (): string => implode("\n", array_map(fn (array $event): string => $this->translator->translate('alert.line', [
                    'event' => (string) $event['title'],
                    'city' => (string) $event['city'],
                    'date' => $this->format->format(new DateTimeImmutable((string) $event['startsAt']), 'full', 'short'),
                ]), array_slice($events, 0, self::ALERT_EVENTS))),
            ],
            $count === 1
                ? $this->routing->generate('event_show', ['slug' => $events[0]['slug']], true)
                : $this->routing->generate('discover_index', $query, true),
        );
    }

    public function eventCancelled(Event $event, bool $byTeam = false): array
    {
        $key = $byTeam ? self::EVENT_CANCELLED_BY_TEAM : self::EVENT_CANCELLED;

        return $this->notifyHolders($event, $this->reservations->findByEvent($event), $key, fn (): array => [
            'event' => $event->getTitle(),
            'date' => $this->format->format($event->getStartsAt(), 'full', 'short'),
        ]);
    }

    public function eventUpdated(Event $event, bool $rescheduled, bool $moved): array
    {
        $reservations = $this->reservations->findByEvent($event);

        if ($rescheduled) {
            foreach ($reservations as $reservation) {
                $this->reservations->save($reservation->resetReminder());
            }

            $this->reservations->getOrm()->flush();
        }

        return $this->notifyHolders($event, $reservations, 'event_updated', fn (bool $confirmed): array => [
            'event' => $event->getTitle(),
            'changes' => implode("\n", array_filter([
                $rescheduled ? $this->translator->translate('email.notification.event_updated.date', [
                    'start' => $this->format->format($event->getStartsAt(), 'full', 'short'),
                    'end' => $this->format->format($event->getEndsAt(), 'full', 'short'),
                ]) : null,
                $moved ? $this->translator->translate('email.notification.event_updated.place', [
                    'place' => $this->place($event, $confirmed),
                ]) : null,
            ])),
        ]);
    }

    public function eventReminder(EventReservation $reservation): array
    {
        $event = $reservation->getEvent();

        return $this->notifyHolders($event, [$reservation], 'event_reminder', fn (): array => [
            'event' => $event->getTitle(),
            'date' => $this->format->format($event->getStartsAt(), 'full', 'short'),
            'place' => $this->place($event),
        ]);
    }

    public function invitation(EventInvitation $invitation): bool
    {
        $event = $invitation->getEvent();
        $organizer = $event->getOrganizer();

        return $this->send(
            $invitation->getEmail(),
            '',
            $invitation->getUser(),
            'invitation',
            fn (): array => [
                'event' => $event->getTitle(),
                'name' => $organizer?->getFullName() ?: $this->translator->translate('event.organizer_fallback'),
                'date' => $this->format->format($event->getStartsAt(), 'full', 'short'),
                'city' => $event->getCityName(),
            ],
            $this->routing->generate('event_invitation_open', ['token' => $invitation->getToken()], true),
        );
    }

    public function teamInvitation(EventCollaborator $collaborator, ?User $user): bool
    {
        $event = $collaborator->getEvent();

        return $this->send(
            $collaborator->getEmail(),
            (string) $user?->getFirstName(),
            $user,
            'team_invitation',
            fn (): array => [
                'event' => $event->getTitle(),
                'name' => $event->getOrganizer()?->getFullName() ?: $this->translator->translate('event.organizer_fallback'),
                'date' => $this->format->format($event->getStartsAt(), 'full', 'short'),
                'role' => $this->translator->translate('my_event.team.roles.' . $collaborator->getRole()->value . '.label'),
            ],
            $this->routing->generate('event_team_invitation', ['token' => $collaborator->getToken()], true),
        );
    }

    public function organizerMessage(EventReservation $reservation, string $content): bool
    {
        $event = $reservation->getEvent();
        $organizer = $event->getOrganizer();
        $author = $reservation->getUser();
        $message = $this->format->forRecipient($organizer, function () use ($reservation, $event, $organizer, $author, $content): Email {
            $values = [
                'event' => $event->getTitle(),
                'name' => $author->getFullName(),
                'reference' => $reservation->getReference(),
                'email' => $author->getEmail(),
            ];

            return $this->compose(
                (string) $organizer->getEmail(),
                $organizer->getFirstName(),
                $this->translator->translate('email.notification.organizer_message.subject', $values),
                $this->translator->translate('email.notification.organizer_message.content', $values),
                $this->translator->translate('email.notification.organizer_message.action'),
                $this->routing->generate('event_attendance_show', ['slug' => $event->getSlug()], true),
                null,
                true,
                [
                    ['quote' => $content],
                    ['text' => $this->translator->translate('email.notification.organizer_message.reply', $values)],
                ],
            );
        });

        $this->inbox->record($organizer, 'organizer_message', ['event' => $event->getTitle()], $this->routing->generate('event_attendance_show', ['slug' => $event->getSlug()], true));

        return $this->deliver($message->replyTo((string) $author->getEmail()));
    }

    public function reservationCancelledByTeam(EventReservation $reservation): bool
    {
        $user = $reservation->getUser();

        return $this->send(
            (string) $user->getEmail(),
            $user->getFirstName(),
            $user,
            'reservation_cancelled_by_team',
            static fn (): array => [
                'event' => $reservation->getEvent()->getTitle(),
                'reference' => $reservation->getReference(),
            ],
            $this->routing->generate('reservation_show', ['reference' => $reservation->getReference()], true),
        );
    }

    public function establishmentReviewed(Establishment $establishment, string $key, string $url, ?string $note = null): bool
    {
        $owner = $establishment->getOwner();

        if ($owner === null) {
            return false;
        }

        return $this->send(
            (string) $owner->getEmail(),
            $owner->getFirstName(),
            $owner,
            $key,
            static fn (): array => ['name' => $establishment->getName()],
            $url,
            null,
            $note === null || $note === '' ? [] : [['quote' => $note]],
        );
    }

    public function providerReviewed(Provider $provider, string $key, string $url, ?string $note = null): bool
    {
        $owner = $provider->getOwner();

        if ($owner === null) {
            return false;
        }

        return $this->send(
            (string) $owner->getEmail(),
            $owner->getFirstName(),
            $owner,
            $key,
            static fn (): array => ['name' => $provider->getName()],
            $url,
            null,
            $note === null || $note === '' ? [] : [['quote' => $note]],
        );
    }

    public function providerInvitation(Provider $provider, string $url, int $days): bool
    {
        $owner = $provider->getOwner();

        if ($owner === null) {
            return false;
        }

        return $this->send(
            (string) $owner->getEmail(),
            $owner->getFirstName(),
            $owner,
            'provider_invitation',
            fn (): array => ['name' => $provider->getName(), 'site' => $this->website->name(), 'days' => $days],
            $url,
        );
    }

    public function serviceRequestTo(ServiceRequestParty $party, ServiceRequest $request, string $key, ?string $note = null): bool
    {
        return $party === ServiceRequestParty::Provider
            ? $this->serviceRequestToProvider($request, $key, $note)
            : $this->serviceRequestToOrganizer($request, $key, $note);
    }

    public function providerReviewReceived(ProviderReview $review): void
    {
        $provider = $review->getProvider();

        if ($provider->getOwner() === null) {
            return;
        }

        $this->notify(
            $provider->getOwner(),
            NotificationType::NewReview,
            'new_provider_review',
            ['author' => $review->getAuthor()->getFullName(), 'name' => $provider->getName(), 'rating' => $review->getRating()],
            $this->providerReviewUrl($review),
        );
    }

    public function providerReviewReplied(ProviderReview $review): void
    {
        $this->notify(
            $review->getAuthor(),
            NotificationType::NewReview,
            'provider_review_reply',
            ['name' => $review->getProvider()->getName()],
            $this->providerReviewUrl($review),
        );
    }

    public function providerReviewRequested(ServiceRequest $request): void
    {
        $this->notify(
            $request->getOrganizer(),
            NotificationType::ReviewRequest,
            'provider_review_request',
            ['provider' => $request->getProviderName(), 'event' => $request->getEventTitle()],
            $this->routing->generate('service_request_show', ['reference' => $request->getReference()], true) . '#service-review',
        );
    }

    private function providerReviewUrl(ProviderReview $review): string
    {
        return $this->routing->generate('provider_show', ['slug' => $review->getProvider()->getSlug()], true) . '#place-review-' . $review->getId();
    }

    private function price(ServiceRequest $request): string
    {
        if ($request->getPrice() === null) {
            return $this->translator->translate('service_request.price_none');
        }

        $currency = $this->website->findCurrency($request->getCurrency());

        return MoneyHelper::format($request->getPrice(), $request->getCurrency(), $currency?->getDecimals() ?? 2, $this->format->locale(), $currency?->getSymbol());
    }

    public function serviceRequestToProvider(ServiceRequest $request, string $key, ?string $note = null): bool
    {
        return $this->serviceRequest($request, $request->getProvider()?->getOwner(), $key, $note);
    }

    public function serviceRequestToOrganizer(ServiceRequest $request, string $key, ?string $note = null): bool
    {
        return $this->serviceRequest($request, $request->getOrganizer(), $key, $note);
    }

    private function serviceRequest(ServiceRequest $request, ?User $recipient, string $key, ?string $note): bool
    {
        if ($recipient === null || $recipient->isDeleted()) {
            return false;
        }

        return $this->send(
            (string) $recipient->getEmail(),
            $recipient->getFirstName(),
            $recipient,
            'service_request_' . $key,
            fn (): array => [
                'event' => $request->getEventTitle(),
                'provider' => $request->getProviderName(),
                'organizer' => $request->getOrganizer()?->getFullName() ?? '',
                'category' => $request->getCategoryName(),
                'city' => $request->getEvent()?->getCityName() ?? '',
                'date' => $this->format->format($request->getStartsAt(), 'full', 'short'),
                'price' => $this->price($request),
            ],
            $this->routing->generate('service_request_show', ['reference' => $request->getReference()], true),
            null,
            $note === null ? [] : [['quote' => $note]],
        );
    }

    public function taskAssigned(AdminTask $task, User $assignee, User $author): bool
    {
        return $this->send(
            (string) $assignee->getEmail(),
            $assignee->getFirstName(),
            $assignee,
            'task_assigned',
            static fn (): array => [
                'title' => $task->getTitle(),
                'name' => $author->getFullName() ?: (string) $author->getEmail(),
            ],
            $this->taskUrl($task),
        );
    }

    public function taskComment(AdminTask $task, User $recipient, User $author, string $excerpt): bool
    {
        $url = $this->taskUrl($task);
        $values = [];
        $message = $this->format->forRecipient($recipient, function () use ($task, $recipient, $author, $excerpt, $url, &$values): Email {
            $values = [
                'title' => $task->getTitle(),
                'name' => $author->getFullName() ?: (string) $author->getEmail(),
            ];

            return $this->compose(
                (string) $recipient->getEmail(),
                $recipient->getFirstName(),
                $this->translator->translate('email.notification.task_comment.subject', $values),
                $this->translator->translate('email.notification.task_comment.content', $values),
                $this->translator->translate('email.notification.task_comment.action'),
                $url,
                null,
                false,
                [['quote' => $excerpt]],
            );
        });

        $this->inbox->record($recipient, 'task_comment', $values, $url);

        return $this->deliver($message);
    }

    private function taskUrl(AdminTask $task): string
    {
        return $this->routing->generate('admin_task_index', ['task' => $task->getId()], true);
    }

    public function waitlistAvailable(EventWaitlist $entry): bool
    {
        $user = $entry->getUser();
        $event = $entry->getEvent();

        return $this->send(
            (string) $user->getEmail(),
            $user->getFirstName(),
            $user,
            'waitlist_available',
            fn (): array => [
                'event' => $event->getTitle(),
                'date' => $this->format->format($event->getStartsAt(), 'full', 'short'),
            ],
            $this->routing->generate('event_show', ['slug' => $event->getSlug()], true),
        );
    }

    public function walletChanged(WalletTransaction $transaction): bool
    {
        $user = $transaction->getWallet()->getUser();

        return $this->send(
            (string) $user->getEmail(),
            $user->getFirstName(),
            $user,
            match ($transaction->getType()) {
                WalletTransactionType::Topup => 'wallet_topup',
                WalletTransactionType::TopupReversal => 'wallet_reversed',
                WalletTransactionType::TopupReturn => 'wallet_restored',
                WalletTransactionType::Refund => 'wallet_refunded',
                WalletTransactionType::Sale => 'wallet_sale',
                default => $transaction->getAmount() > 0 ? 'wallet_credited' : 'wallet_debited',
            },
            fn (): array => [
                'amount' => $this->tikos->format(abs($transaction->getAmount())),
                'balance' => $this->tikos->format($transaction->getBalanceAfter()),
                'event' => (string) $transaction->getReason(),
            ],
            $this->routing->generate('wallet_index', [], true),
            null,
            $transaction->getReason() === null || !in_array($transaction->getType(), WalletTransactionType::manual(), true) ? [] : [['quote' => $transaction->getReason()]],
        );
    }

    public function membershipRenewed(Membership $membership): bool
    {
        return $this->membership($membership->getUser(), 'membership_renewed', $membership->getPlan(), fn (): array => [
            'amount' => $this->tikos->format($membership->getPrice()),
            'date' => $this->format->format($membership->getEndsAt(), 'long', 'none'),
        ]);
    }

    public function membershipUnfunded(Membership $membership, int $price): bool
    {
        return $this->membership($membership->getUser(), 'membership_unfunded', $membership->getPlan(), fn (): array => [
            'amount' => $this->tikos->format($price),
            'date' => $this->format->format($membership->getEndsAt(), 'long', 'none'),
        ], 'wallet_index');
    }

    public function membershipEnded(User $user, MembershipPlan $plan): bool
    {
        return $this->membership($user, 'membership_ended', $plan, static fn (): array => []);
    }

    private function membership(User $user, string $key, MembershipPlan $plan, callable $parameters, string $route = 'membership_index'): bool
    {
        return $this->send(
            (string) $user->getEmail(),
            $user->getFirstName(),
            $user,
            $key,
            fn (): array => ['plan' => (string) $plan->translate()?->getName()] + $parameters(),
            $this->routing->generate($route, [], true),
        );
    }

    public function purchaseReversed(TikoPurchase $purchase, string $key, int $balance, ?DateTimeImmutable $deadline): bool
    {
        $contact = (string) $this->website->contactEmail();

        if ($contact === '') {
            return false;
        }

        return $this->deliver($this->format->forRecipient(null, function () use ($purchase, $key, $balance, $deadline, $contact): Email {
            $user = $purchase->getUser();
            $values = [
                'reference' => $purchase->getReference(),
                'name' => $user->getFullName() ?: (string) $user->getEmail(),
                'price' => MoneyHelper::format($purchase->getPrice(), $purchase->getCurrency(), TikoFormatter::DECIMALS, $this->format->locale()),
                'refunded' => MoneyHelper::format($purchase->getRefunded(), $purchase->getCurrency(), TikoFormatter::DECIMALS, $this->format->locale()),
                'tikos' => $this->tikos->format($purchase->getReversedTikos()),
            ];
            $blocks = [];

            if (!$purchase->isLive()) {
                $blocks[] = ['text' => $this->translator->translate('email.purchase_reversed.test')];
            }

            if ($deadline !== null) {
                $blocks[] = ['text' => $this->translator->translate('email.purchase_reversed.deadline', ['date' => $this->format->format($deadline, 'long', 'short')])];
            }

            if ($balance < 0) {
                $blocks[] = ['text' => $this->translator->translate('email.purchase_reversed.debt', ['amount' => $this->tikos->format(abs($balance))])];
            }

            return $this->compose(
                $contact,
                '',
                $this->translator->translate('email.purchase_reversed.' . $key . '.subject', $values),
                $this->translator->translate('email.purchase_reversed.' . $key . '.content', $values),
                $this->translator->translate('email.purchase_reversed.action'),
                $this->routing->generate('admin_tiko_purchase_index', ['q' => $purchase->getReference()], true),
                blocks: $blocks,
            );
        }));
    }

    public function withdrawalDecided(TikoWithdrawal $withdrawal): bool
    {
        $user = $withdrawal->getUser();
        $refused = $withdrawal->getNote() !== null;

        return $this->send(
            (string) $user->getEmail(),
            $user->getFirstName(),
            $user,
            $refused ? 'withdrawal_refused' : 'withdrawal_sent',
            fn (): array => [
                'tikos' => $this->tikos->format($withdrawal->getTikos()),
                'amount' => MoneyHelper::format($withdrawal->getAmount(), $withdrawal->getCurrency(), TikoFormatter::DECIMALS, $this->format->locale()),
            ],
            $this->routing->generate('wallet_withdraw', [], true),
            null,
            $refused ? [['quote' => $withdrawal->getNote()]] : [],
        );
    }

    public function storeOrderPlaced(StoreOrder $order): void
    {
        $this->storeOrderChanged($order, 'store_order_placed');
        $contact = (string) $this->website->contactEmail();

        if ($contact === '') {
            return;
        }

        $this->deliver($this->format->forRecipient(null, function () use ($order, $contact): Email {
            $user = $order->getUser();
            $values = [
                'reference' => $order->getReference(),
                'name' => $user->getFullName() ?: (string) $user->getEmail(),
                'total' => $this->tikos->format($order->getTotal()),
            ];

            return $this->compose(
                $contact,
                '',
                $this->translator->translate('email.store_order.subject', $values),
                $this->translator->translate('email.store_order.content', $values),
                $this->translator->translate('email.store_order.action'),
                $this->routing->generate('admin_store_order_show', ['id' => $order->getId()], true),
                blocks: [['text' => $this->orderLines($order)]],
            );
        }));
    }

    public function storeOrderChanged(StoreOrder $order, string $key): bool
    {
        $user = $order->getUser();

        if ($user->isDeleted()) {
            return false;
        }

        $blocks = match ($key) {
            'store_order_placed' => [['text' => $this->orderLines($order)]],
            'store_order_shipped', 'store_order_tracking' => array_filter([
                ['text' => implode(' · ', array_filter([$order->getCarrier(), $order->getTrackingNumber()]))],
            ], static fn (array $block): bool => $block['text'] !== ''),
            'store_order_cancelled' => $order->getCancelNote() === null ? [] : [['quote' => $order->getCancelNote()]],
            default => [],
        };

        return $this->send(
            (string) $user->getEmail(),
            $user->getFirstName(),
            $user,
            $key,
            fn (): array => [
                'reference' => $order->getReference(),
                'total' => $this->tikos->format($order->getTotal()),
            ],
            $this->routing->generate('store_order', ['reference' => $order->getReference()], true),
            null,
            array_values($blocks),
        );
    }

    private function orderLines(StoreOrder $order): string
    {
        return implode("\n", array_map(
            fn (StoreOrderItem $item): string => sprintf(
                '%d × %s — %s',
                $item->getQuantity(),
                implode(' · ', array_filter([$item->getName(), $item->getOptions()])),
                $this->tikos->format($item->getTotal()),
            ),
            iterator_to_array($order->getItems(), false),
        ));
    }

    public function passwordReset(User $user, string $url, int $minutes): bool
    {
        return $this->send(
            (string) $user->getEmail(),
            $user->getFirstName(),
            $user,
            'password_reset',
            fn (): array => ['site' => $this->website->name(), 'minutes' => $minutes],
            $url,
        );
    }

    public function emailChanged(User $user, string $previousEmail): bool
    {
        return $this->send(
            $previousEmail,
            $user->getFirstName(),
            $user,
            'email_changed',
            fn (): array => ['site' => $this->website->name()],
            $this->routing->generate('contact_index', [], true),
        );
    }

    private function place(Event $event, bool $confirmed = true): string
    {
        $precise = $confirmed || $event->isAddressVisible();

        return implode(', ', array_filter([
            $precise ? $event->getVenueName() : null,
            $precise ? $event->getPostalAddress() : $event->getCityName(),
            GeoHelper::countryName($event->getCountryCode(), $this->format->locale()),
        ]));
    }

    private function notifyHolders(Event $event, array $reservations, string $key, callable $parameters): array
    {
        $recipients = [];

        foreach ($reservations as $reservation) {
            if (!$reservation->getStatus()->holdsPlaces()) {
                continue;
            }

            foreach ($reservation->getParticipants() as $participant) {
                $recipients[mb_strtolower($participant->getEmail())] ??= [$participant->getFirstName(), null, $reservation->isConfirmed()];
            }

            $user = $reservation->getUser();
            $recipients[mb_strtolower((string) $user->getEmail())] = [$user->getFirstName(), $user, $reservation->isConfirmed()];
        }

        $url = $this->routing->generate('event_show', ['slug' => $event->getSlug()], true);
        $failed = [];

        foreach ($recipients as $email => [$name, $user, $confirmed]) {
            if (!$this->send((string) $email, $name, $user, $key, static fn (): array => $parameters($confirmed), $url)) {
                $failed[] = (string) $email;
            }
        }

        return $failed;
    }

    public function reportReceived(EventReport $report): bool
    {
        $contact = (string) $this->website->contactEmail();

        if ($contact === '') {
            return false;
        }

        $message = $this->format->forRecipient(null, function () use ($report, $contact): Email {
            $values = [
                'event' => $report->getEventTitle(),
                'number' => $report->getId(),
                'reason' => $this->translator->translate($report->getReason()->label()),
            ];

            return $this->compose(
                $contact,
                '',
                $this->translator->translate('email.report.received.subject', $values),
                $this->translator->translate('email.report.received.content', $values),
                $this->translator->translate('email.report.received.action'),
                $this->routing->generate('admin_report_show', ['id' => $report->getId()], true),
                blocks: [['quote' => $report->getMessage()]],
            );
        });

        return $this->deliver($message);
    }

    public function memberReportReceived(UserReport $report): bool
    {
        $contact = (string) $this->website->contactEmail();

        if ($contact === '') {
            return false;
        }

        return $this->deliver($this->format->forRecipient(null, function () use ($report, $contact): Email {
            $values = [
                'name' => $report->getTargetName(),
                'reason' => $this->translator->translate($report->getReason()->label()),
            ];

            return $this->compose(
                $contact,
                '',
                $this->translator->translate('email.member_report.subject', $values),
                $this->translator->translate('email.member_report.' . $report->getAbout(), $values),
                $this->translator->translate('email.report.received.action'),
                $this->routing->generate('admin_member_report_show', ['id' => $report->getId()], true),
                blocks: [['quote' => $report->getMessage()]],
            );
        }));
    }

    public function reportMessage(EventReport $report, ReportParty $party, string $content, ?string $notice = null): bool
    {
        $user = $party === ReportParty::Organizer ? $report->getOrganizer() : $report->getReporter();
        $email = $party === ReportParty::Organizer ? (string) $user?->getEmail() : $report->getEmail();

        if ($email === '') {
            return false;
        }

        $event = $report->getEvent();
        $visible = $event !== null && $event->isVisibleTo($user);
        $contact = (string) $this->website->replyEmail();
        $values = [
            'event' => $report->getEventTitle(),
            'number' => $report->getId(),
        ];

        $message = $this->format->forRecipient($user, fn (): Email => $this->compose(
            $email,
            (string) $user?->getFirstName(),
            $this->translator->translate('email.report.subject.' . $party->value, $values),
            $notice ?? $this->translator->translate('email.report.message', $values),
            $visible ? $this->translator->translate('email.report.action') : null,
            $visible ? $this->routing->generate('event_show', ['slug' => $event->getSlug()], true) : null,
            null,
            $contact !== '',
            [
                ['quote' => $content],
                ['text' => $contact === '' ? null : $this->translator->translate('email.report.reply', ['email' => $contact])],
            ],
        ));

        return $this->deliver($contact !== '' ? $message->replyTo($contact) : $message);
    }

    public function contactReceived(ContactMessage $message): bool
    {
        $contact = (string) $this->website->contactEmail();

        if ($contact === '') {
            return false;
        }

        return $this->deliver($this->format->forRecipient(null, function () use ($message, $contact): Email {
            $values = [
                'name' => $message->getName(),
                'email' => $message->getEmail(),
                'number' => $message->getId(),
                'subject' => $message->getTopic() ?? $this->translator->translate('contact.no_subject'),
            ];

            return $this->compose(
                $contact,
                '',
                $this->translator->translate('email.contact.received.subject', $values),
                $this->translator->translate('email.contact.received.content', $values),
                $this->translator->translate('email.contact.received.action'),
                $this->routing->generate('admin_contact_show', ['id' => $message->getId()], true),
                blocks: [['quote' => $message->getMessage()]],
            );
        }));
    }

    public function contactReply(ContactMessage $message, string $content): bool
    {
        return $this->deliver($this->format->forRecipient($message->getUser(), fn (): Email => $this->composeContact(
            $message,
            $message->getUser()?->getFirstName() ?: $message->getName(),
            $this->translator->translate('email.contact.reply.subject', [
                'site' => $this->website->name(),
                'number' => $message->getId(),
            ]),
            $this->translator->translate('email.contact.reply.content'),
            [
                ['quote' => $content],
                ['text' => $this->translator->translate('email.contact.reply.original', [
                    'date' => $this->format->format($message->getCreatedAt(), 'long', 'short'),
                ])],
                ['quote' => $message->getMessage()],
            ],
        )));
    }

    public function contactAutoReply(ContactMessage $message, string $subject, string $content): bool
    {
        $values = [
            '{site}' => $this->website->name(),
            '{number}' => (string) $message->getId(),
        ];

        $email = $this->format->forRecipient($message->getUser(), fn (): Email => $this->composeContact(
            $message,
            (string) $message->getUser()?->getFirstName(),
            strtr($subject, $values),
            strtr($content, $values),
        ));

        return $this->deliver($email->addHeader('Auto-Submitted', 'auto-replied')->addHeader('X-Auto-Response-Suppress', 'All'));
    }

    private function composeContact(ContactMessage $message, string $name, string $subject, string $content, array $blocks = []): Email
    {
        $settings = $this->website->contact();
        $contact = (string) $this->website->contactEmail();
        $reply = (string) $this->website->replyEmail();
        $notice = $reply === ''
            ? $this->translator->translate('email.contact.no_reply')
            : $this->translator->translate('email.report.reply', ['email' => $reply]);

        $email = $this->compose(
            $message->getEmail(),
            $name,
            $subject,
            $blocks === [] ? trim($content) . "\n\n" . $notice : trim($content),
            $reply === '' ? $this->translator->translate('email.contact.write') : null,
            $reply === '' ? $this->routing->generate('contact_index', [], true) : null,
            null,
            $reply !== '',
            $blocks === [] ? [] : [$blocks[0], ['text' => $notice], ...array_slice($blocks, 1)],
        );

        if ($contact !== '' && $settings?->isEmailAsSender()) {
            $email->from(new Address($contact, $this->website->name()));
        }

        return $reply === '' ? $email : $email->replyTo($reply);
    }

    private function notifyOrganizer(EventReservation $reservation, NotificationType $type, string $key, array $parameters = []): void
    {
        $event = $reservation->getEvent();
        $user = $reservation->getUser();

        foreach (array_filter([$event->getOrganizer(), ...$this->team->managers($event)]) as $recipient) {
            if ($recipient->getId() === $user->getId()) {
                continue;
            }

            $this->notify($recipient, $type, $key, $parameters + [
                'event' => $event->getTitle(),
                'name' => $user->getFullName(),
                'count' => count($reservation->getParticipants()),
            ], $this->routing->generate('event_attendance_show', ['slug' => $event->getSlug()], true));
        }
    }

    private function notify(User $user, NotificationType $type, string $key, array $parameters, string $url): void
    {
        if (!$user->wantsNotification($type)) {
            $this->inbox->record($user, $key, $this->format->forRecipient($user, static fn (): array => array_map(
                static fn (mixed $value): mixed => $value instanceof Closure ? $value() : $value,
                $parameters,
            )), $url, false);
        }

        if ($user->wantsNotification($type)) {
            $this->send(
                (string) $user->getEmail(),
                $user->getFirstName(),
                $user,
                $key,
                static fn (): array => array_map(
                    static fn (mixed $value): mixed => $value instanceof Closure ? $value() : $value,
                    $parameters,
                ),
                $url,
                $this->routing->generate('settings_notifications', [], true),
            );
        }
    }

    private function send(string $email, string $name, ?User $user, string $key, callable $parameters, string $url, ?string $settingsUrl = null, array $blocks = []): bool
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $values = [];
        $message = $this->format->forRecipient($user, function () use ($email, $name, $key, $parameters, $url, $settingsUrl, $blocks, &$values): Email {
            $values = $parameters();

            return $this->compose(
                $email,
                $name,
                $this->translator->translate('email.notification.' . $key . '.subject', $values),
                $this->translator->translate('email.notification.' . $key . '.content', $values),
                $this->translator->translate('email.notification.' . $key . '.action'),
                $url,
                $settingsUrl,
                false,
                $blocks,
            );
        });

        if ($user !== null) {
            $this->inbox->record($user, $key, $values, $url);
        }

        return $this->deliver($message);
    }

    private function compose(string $email, string $name, string $subject, string $content, ?string $action, ?string $url, ?string $settingsUrl = null, bool $replyable = false, array $blocks = []): Email
    {
        return (new Email())
            ->to($email)
            ->subject($subject)
            ->html($this->view->render('emails/notification.html.twig', [
                'title' => $subject,
                'name' => $name,
                'message' => $content,
                'action' => $action,
                'actionUrl' => $url,
                'settingsUrl' => $settingsUrl,
                'replyable' => $replyable,
                'blocks' => $blocks,
            ]))
            ->text(rtrim(implode("\n\n", array_filter([
                $content,
                ...array_map(static fn (array $block): string => trim((string) ($block['quote'] ?? $block['text'] ?? '')), $blocks),
                $url,
            ]))));
    }

    private function deliver(Email $message): bool
    {
        try {
            $this->mailer->send($message);
        } catch (MailerException) {
            return false;
        }

        return true;
    }
}
