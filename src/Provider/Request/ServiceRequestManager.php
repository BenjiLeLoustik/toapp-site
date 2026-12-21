<?php

declare(strict_types=1);

namespace App\Provider\Request;

use App\Entity\Event;
use App\Entity\Provider;
use App\Entity\ProviderCategory;
use App\Entity\ServiceRequest;
use App\Entity\ServiceRequestEntry;
use App\Entity\User;
use App\Helper\MoneyHelper;
use App\Notification\NotificationManager;
use App\Provider\ProviderAvailability;
use App\Provider\Request\Enum\ServiceRequestEntryType;
use App\Provider\Request\Enum\ServiceRequestParty;
use App\Provider\Request\Enum\ServiceRequestStatus;
use App\Repository\EventRepository;
use App\Repository\ProviderRepository;
use App\Repository\ServiceRequestEntryRepository;
use App\Repository\ServiceRequestRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Website\WebsiteContext;
use Closure;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class ServiceRequestManager
{
    public const NOTE_MAX_LENGTH = 1000;

    public const MESSAGE_MAX_LENGTH = 2000;

    public const PRICE_MAX = 100000;

    private const DEFAULT_DECIMALS = 2;

    private const REFERENCE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private ServiceRequestRepository $requests,
        private ServiceRequestEntryRepository $entries,
        private ProviderRepository $providers,
        private EventRepository $events,
        private ProviderAvailability $availability,
        private NotificationManager $notifications,
        private WebsiteContext $website,
    ) {
    }

    public function get(string $reference, User $user): ServiceRequest
    {
        $request = $this->requests->findOneByReference($reference);

        if ($request === null || (!$request->isOrganizedBy($user) && !$request->isProvidedBy($user))) {
            throw new NotFoundException('service_request.not_found');
        }

        return $request;
    }

    public function find(int $id): ServiceRequest
    {
        return $this->requests->find($id) ?? throw new NotFoundException('service_request.not_found');
    }

    public function forUser(User $user, ServiceRequestParty $party): array
    {
        if ($party !== ServiceRequestParty::Provider) {
            return $this->requests->findByOrganizer($user);
        }

        $provider = $this->providers->findOneByOwner($user);

        return $provider === null ? [] : $this->requests->findByProvider($provider);
    }

    public function eventsFor(User $user): array
    {
        return array_values(array_filter(
            array_reverse($this->events->findByOrganizer($user)),
            fn (Event $event): bool => $this->accepts($event),
        ));
    }

    public function accepts(Event $event): bool
    {
        return !$event->isCancelled() && !$event->isDeleted() && $event->getStartsAt() > new DateTimeImmutable();
    }

    public function problem(Provider $provider, Event $event): ?string
    {
        return match (true) {
            $provider->isOwnedBy($event->getOrganizer()) => 'service_request.own_provider',
            !$this->accepts($event) => 'service_request.event_closed',
            !$provider->isApproved() || $provider->getOwner()->isBlocked() => 'service_request.provider_unavailable',
            $this->requests->hasOpen($event, $provider) => 'service_request.already_sent',
            !$this->availability->covers($provider, $event) => 'service_request.out_of_zone',
            !$this->availability->isFree($provider, $event->getStartsAt(), $event->getEndsAt()) => 'service_request.provider_busy',
            default => null,
        };
    }

    public function create(Provider $provider, Event $event, ProviderCategory $category, string $message, User $organizer): ServiceRequest
    {
        if (!$event->isOrganizedBy($organizer) || !$provider->hasCategory($category)) {
            throw new BadRequestException('service_request.invalid');
        }

        $request = (new ServiceRequest())
            ->setReference($this->generateReference())
            ->setEvent($event)
            ->setProvider($provider)
            ->setOrganizer($organizer)
            ->setCategory($category);
        $this->record($request, ServiceRequestEntryType::Created, $organizer, $message, ServiceRequestParty::Organizer);

        $this->entityManager->transactional(function () use ($provider, $event, $request): void {
            $this->providers->lock($provider);
            $problem = $this->problem($provider, $event);

            if ($problem !== null) {
                throw new BadRequestException($problem);
            }

            $this->entityManager->persist($request);
        });

        $this->notifications->serviceRequestToProvider($request, 'received', $message);

        return $request;
    }

    public function message(ServiceRequest $request, User $user, string $content): void
    {
        $party = $this->party($request, $user);
        $content = trim($content);

        if ($content === '') {
            throw new BadRequestException('service_request.message_empty');
        }

        if (mb_strlen($content) > self::MESSAGE_MAX_LENGTH) {
            throw new BadRequestException('service_request.message_too_long', ['max' => self::MESSAGE_MAX_LENGTH]);
        }

        $silent = $this->hasUnread($request, $party->other());

        $this->transition($request, function () use ($request, $user, $party, $content): void {
            if (!$request->isDiscussable()) {
                throw new BadRequestException('service_request.discussion_closed');
            }

            $this->record($request, ServiceRequestEntryType::Message, $user, $content, $party);
        });

        if (!$silent) {
            $this->notifications->serviceRequestTo($party->other(), $request, 'message', $content);
        }
    }

    public function offer(ServiceRequest $request, User $user, string $amount, string $note): void
    {
        $party = $this->party($request, $user);
        $price = $this->amount($amount, $request->getCurrency());
        $note = $this->note($note);

        $this->transition($request, function () use ($request, $user, $party, $price, $note): void {
            if (!$request->isPending() || $request->getProvider() === null || $request->getOrganizer() === null) {
                throw new BadRequestException('service_request.closed');
            }

            if ($request->getPrice() === $price && $request->getOfferedBy() === $party) {
                throw new BadRequestException('service_request.same_offer');
            }

            $request->setOffer($price, $party);
            $this->record($request, ServiceRequestEntryType::Offer, $user, $note, $party, $price);
        });

        $this->notifications->serviceRequestTo($party->other(), $request, 'offer', $note);
    }

    public function accept(ServiceRequest $request, User $user, string $note, string $price): void
    {
        $party = $this->party($request, $user);
        $note = $this->note($note);

        $this->transition($request, function () use ($request, $user, $party, $note, $price): void {
            $provider = $request->getProvider();
            $asProvider = $party === ServiceRequestParty::Provider;

            if (!$request->isPending() || $provider === null || $request->getEvent() === null || !$this->accepts($request->getEvent())) {
                throw new BadRequestException('service_request.closed');
            }

            if ($request->getDecider() !== $party) {
                throw new BadRequestException('service_request.waiting');
            }

            if ((string) $request->getPrice() !== $price) {
                throw new BadRequestException('service_request.offer_changed');
            }

            if (!$provider->isApproved() || $provider->getOwner()->isBlocked()) {
                throw new BadRequestException($asProvider ? 'service_request.not_approved' : 'service_request.provider_unavailable');
            }

            if (!$this->isFree($request)) {
                throw new BadRequestException($asProvider ? 'service_request.slot_taken' : 'service_request.provider_busy');
            }

            $request->setStatus(ServiceRequestStatus::Accepted);
            $this->record($request, ServiceRequestEntryType::Accepted, $user, $note, $party, $request->getPrice());
        });

        $this->notifications->serviceRequestTo($party->other(), $request, $party === ServiceRequestParty::Provider ? 'accepted' : 'confirmed', $note);
    }

    public function isFree(ServiceRequest $request): bool
    {
        return $request->getProvider() !== null
            && $this->availability->isFree($request->getProvider(), $request->getStartsAt(), $request->getEndsAt(), $request->getId());
    }

    public function markSeen(ServiceRequest $request, User $user): void
    {
        $party = $request->partyOf($user);
        $last = $this->entries->lastId($request);

        if ($party !== null && $last > $request->getSeen($party)) {
            $this->requests->save($request->setSeen($party, $last), true);
        }
    }

    public function unread(User $user, ServiceRequestParty $party): array
    {
        return $this->entries->countUnread($user, $party);
    }

    public function refuse(ServiceRequest $request, User $user, string $note): void
    {
        $this->assertProvider($request, $user);
        $note = $this->note($note);

        $this->transition($request, function () use ($request, $user, $note): void {
            if (!$request->isPending()) {
                throw new BadRequestException('service_request.closed');
            }

            $request->setStatus(ServiceRequestStatus::Refused);
            $this->record($request, ServiceRequestEntryType::Refused, $user, $note, ServiceRequestParty::Provider);
        });

        $this->notifications->serviceRequestToOrganizer($request, 'refused', $note);
    }

    public function withdraw(ServiceRequest $request, User $user, string $note): void
    {
        $this->assertProvider($request, $user);
        $note = $this->note($note, true);

        $this->transition($request, function () use ($request, $user, $note): void {
            if (!$request->isAccepted() || !$request->isActive()) {
                throw new BadRequestException('service_request.closed');
            }

            $request->setStatus(ServiceRequestStatus::Cancelled);
            $this->record($request, ServiceRequestEntryType::Withdrawn, $user, $note, ServiceRequestParty::Provider);
        });

        $this->notifications->serviceRequestToOrganizer($request, 'withdrawn', $note);
    }

    public function cancel(ServiceRequest $request, User $user, string $note): void
    {
        if (!$request->isOrganizedBy($user)) {
            throw new NotFoundException('service_request.not_found');
        }

        $note = $this->note($note);
        $this->close($request, ServiceRequestEntryType::Cancelled, $user, $note, ServiceRequestParty::Organizer);
        $this->notifications->serviceRequestToProvider($request, 'cancelled', $note);
    }

    public function cancelByTeam(ServiceRequest $request, User $admin, string $note): void
    {
        $note = $this->note($note, true);
        $this->close($request, ServiceRequestEntryType::CancelledByTeam, $admin, $note, ServiceRequestParty::Team);
        $this->notifications->serviceRequestToProvider($request, 'cancelled_by_team', $note);
        $this->notifications->serviceRequestToOrganizer($request, 'cancelled_by_team', $note);
    }

    public function eventChanged(Event $event, bool $rescheduled): void
    {
        foreach ($this->requests->findOpenByEvent($event) as $request) {
            $reopened = false;

            $this->transition($request, function () use ($request, $event, $rescheduled, &$reopened): void {
                if (!$request->getStatus()->isOpen()) {
                    return;
                }

                $provider = $request->getProvider();
                $reopened = $request->isAccepted() && ($rescheduled || $provider === null || !$this->availability->covers($provider, $event));
                $request->followEvent()->restateOffer();

                if ($reopened) {
                    $request->setStatus(ServiceRequestStatus::Pending);
                }

                $this->record($request, $reopened ? ServiceRequestEntryType::Reopened : ServiceRequestEntryType::EventChanged, $event->getOrganizer(), null, ServiceRequestParty::Organizer);
            });

            if ($request->getStatus()->isOpen()) {
                $this->notifications->serviceRequestToProvider($request, $reopened ? 'reopened' : 'event_changed');
            }
        }
    }

    public function eventCancelled(Event $event): void
    {
        foreach ($this->requests->findOpenByEvent($event) as $request) {
            if (!$request->isActive()) {
                continue;
            }

            $this->close($request, ServiceRequestEntryType::EventCancelled, null, null, null);
            $this->notifications->serviceRequestToProvider($request, 'event_cancelled');
        }
    }

    public function accountClosed(User $user): void
    {
        $provider = $this->providers->findOneByOwner($user);

        foreach ($provider === null ? [] : $this->requests->findUpcomingByProvider($provider) as $request) {
            $this->close($request, ServiceRequestEntryType::AccountClosed, null, null, ServiceRequestParty::Provider);
            $this->notifications->serviceRequestToOrganizer($request, 'account_closed');
        }

        foreach ($this->entries->findBy(['author' => $user]) as $entry) {
            $this->entries->save($entry->setContent(null));
        }

        $this->entityManager->flush();
    }

    private function close(ServiceRequest $request, ServiceRequestEntryType $type, ?User $author, ?string $note, ?ServiceRequestParty $party): void
    {
        $this->transition($request, function () use ($request, $type, $author, $note, $party): void {
            if (!$request->isActive()) {
                throw new BadRequestException('service_request.closed');
            }

            $request->setStatus(ServiceRequestStatus::Cancelled);
            $this->record($request, $type, $author, $note, $party);
        });
    }

    private function transition(ServiceRequest $request, Closure $change): void
    {
        $this->entityManager->transactional(function () use ($request, $change): void {
            if ($request->getProvider() !== null) {
                $this->providers->lock($request->getProvider());
            }

            $this->entityManager->refresh($request);
            $change();
            $this->entityManager->persist($request);
        });
    }

    private function record(ServiceRequest $request, ServiceRequestEntryType $type, ?User $author, ?string $content, ?ServiceRequestParty $party, ?int $amount = null): void
    {
        $request->addEntry(
            (new ServiceRequestEntry())
                ->setType($type)
                ->setAuthor($author)
                ->setContent($content)
                ->setParty($party)
                ->setAmount($amount)
        );
    }

    private function assertProvider(ServiceRequest $request, User $user): void
    {
        if (!$request->isProvidedBy($user)) {
            throw new NotFoundException('service_request.not_found');
        }
    }

    private function party(ServiceRequest $request, User $user): ServiceRequestParty
    {
        return $request->partyOf($user) ?? throw new NotFoundException('service_request.not_found');
    }

    private function hasUnread(ServiceRequest $request, ServiceRequestParty $party): bool
    {
        return $this->entries->lastId($request, $party->other()) > $request->getSeen($party);
    }

    private function amount(string $amount, string $currency): int
    {
        $amount = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim($amount));

        if (preg_match('/^\d{1,6}(?:\.\d+)?$/', $amount) !== 1 || (float) $amount <= 0 || (float) $amount > self::PRICE_MAX) {
            throw new BadRequestException('service_request.price_invalid', ['max' => self::PRICE_MAX]);
        }

        $minor = MoneyHelper::toMinor($amount, $this->website->findCurrency($currency)?->getDecimals() ?? self::DEFAULT_DECIMALS);

        return $minor > 0 ? $minor : throw new BadRequestException('service_request.price_invalid', ['max' => self::PRICE_MAX]);
    }

    private function note(string $note, bool $required = false): ?string
    {
        $note = mb_substr(trim($note), 0, self::NOTE_MAX_LENGTH);

        if ($required && $note === '') {
            throw new BadRequestException('service_request.note_required');
        }

        return $note === '' ? null : $note;
    }

    private function generateReference(): string
    {
        $max = strlen(self::REFERENCE_ALPHABET) - 1;

        do {
            $reference = '';

            for ($i = 0; $i < ServiceRequest::REFERENCE_LENGTH; $i++) {
                $reference .= self::REFERENCE_ALPHABET[random_int(0, $max)];
            }
        } while ($this->requests->referenceExists($reference));

        return $reference;
    }
}
