<?php

declare(strict_types=1);

namespace App\Event\Boost;

use App\Entity\Event;
use App\Entity\EventBoost;
use App\Entity\User;
use App\Event\Enum\BoostFormat;
use App\Event\Enum\EventAccess;
use App\Repository\BoostOfferRepository;
use App\Repository\EventBoostRepository;
use App\Repository\EventRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\Shop\ShopSettingsManager;
use App\Wallet\WalletManager;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class BoostManager
{
    private const PAYMENT = 'BO-%s';

    private const REFUND = 'BR-%s';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private BoostOfferRepository $offers,
        private EventBoostRepository $boosts,
        private EventRepository $events,
        private ShopSettingsManager $settings,
        private WalletManager $wallets,
    ) {
    }

    public function isOpen(): bool
    {
        return $this->settings->get()->isBoostsOpen();
    }

    public function isEligible(Event $event): bool
    {
        return $event->isPublished() && !$event->isPast() && $event->getAccess() === EventAccess::Public;
    }

    public function included(Event $event): ?BoostFormat
    {
        return $event->getOrganizer()?->getEventFormat();
    }

    public function offers(Event $event): array
    {
        $groups = [];

        foreach ($this->offers->findEnabled() as $offer) {
            $end = $this->start($event, $offer->getFormat())->modify(sprintf('+%d days', $offer->getDays()));
            $groups[$offer->getFormat()->value][] = [
                'offer' => $offer,
                'endsAt' => $end,
                'available' => $end <= $event->getEndsAt(),
            ];
        }

        return array_map(static fn (BoostFormat $format): array => [
            'format' => $format,
            'rows' => $groups[$format->value],
        ], array_values(array_filter(BoostFormat::cases(), fn (BoostFormat $format): bool => isset($groups[$format->value]) && !$this->covers($event, $format))));
    }

    public function history(Event $event): array
    {
        return $this->boosts->findByEvent($event);
    }

    public function refundable(Event $event): int
    {
        $now = new DateTimeImmutable();

        return array_sum(array_map(
            static fn (EventBoost $boost): int => $boost->unusedAmount($now),
            $this->boosts->findUnfinished($event, $now, BoostFormat::Large),
        ));
    }

    public function buy(Event $event, User $user, int $offerId, int $price): void
    {
        $this->entityManager->transactional(function () use ($event, $user, $offerId, $price): void {
            $this->events->lock($event);
            $this->entityManager->refresh($event);

            if (!$this->isOpen()) {
                throw new BadRequestException('boost.closed');
            }

            if (!$this->isEligible($event)) {
                throw new BadRequestException('boost.not_eligible');
            }

            $offer = $this->offers->findOneBy(['id' => $offerId, 'enabled' => true]) ?? throw new NotFoundException('boost.offer_not_found');

            if ($offer->getPrice() !== $price) {
                throw new BadRequestException('boost.price_changed');
            }

            if ($this->covers($event, $offer->getFormat())) {
                throw new BadRequestException('boost.included');
            }

            $reference = $this->wallets->reference();
            $format = $offer->getFormat();
            $boost = new EventBoost($event, $user, $offer, $reference, $this->start($event, $format));

            if ($boost->getEndsAt() > $event->getEndsAt()) {
                throw new BadRequestException('boost.too_long');
            }

            if ($format === BoostFormat::Top) {
                $this->refund($event, BoostFormat::Large);
                $event->setBoostedUntil($boost->getEndsAt())->setHighlightedUntil(null);
            } else {
                $event->setHighlightedUntil($boost->getEndsAt());
            }

            if ($price > 0) {
                $this->wallets->record($user, WalletTransactionType::Boost, -$price, sprintf(self::PAYMENT, $reference), $event->getTitle());
            }

            $this->entityManager->persist($boost);
            $this->entityManager->persist($event);
        });
    }

    public function stop(Event $event): void
    {
        $this->entityManager->transactional(function () use ($event): void {
            $this->events->lock($event);
            $this->refund($event);
            $this->entityManager->persist($event->setBoostedUntil(null)->setHighlightedUntil(null));
        });
    }

    private function covers(Event $event, BoostFormat $format): bool
    {
        return in_array($this->included($event), [BoostFormat::Top, $format], true);
    }

    private function refund(Event $event, ?BoostFormat $format = null): void
    {
        $now = new DateTimeImmutable();

        foreach ($this->boosts->findUnfinished($event, $now, $format) as $boost) {
            $amount = $boost->unusedAmount($now);

            if ($amount > 0) {
                $this->wallets->record($boost->getUser(), WalletTransactionType::BoostRefund, $amount, sprintf(self::REFUND, $boost->getReference()), $event->getTitle());
            }

            $this->entityManager->persist($boost->stop($amount, $now));
        }
    }

    private function start(Event $event, BoostFormat $format): DateTimeImmutable
    {
        $dates = [new DateTimeImmutable(), $event->getBoostedUntil()];

        if ($format === BoostFormat::Large) {
            $dates[] = $event->getHighlightedUntil();
        }

        return max(array_filter($dates));
    }
}
