<?php

declare(strict_types=1);

namespace App\Event\Boost;

use App\Entity\BoostOffer;
use App\Entity\Event;
use App\Entity\EventBoost;
use App\Entity\User;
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

    public function offers(Event $event): array
    {
        $start = $this->start($event);

        return array_map(static function (BoostOffer $offer) use ($event, $start): array {
            $end = $start->modify(sprintf('+%d days', $offer->getDays()));

            return [
                'offer' => $offer,
                'endsAt' => $end,
                'available' => $end <= $event->getEndsAt(),
            ];
        }, $this->offers->findEnabled());
    }

    public function history(Event $event): array
    {
        return $this->boosts->findByEvent($event);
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

            $reference = $this->wallets->reference();
            $boost = new EventBoost($event, $user, $offer, $reference, $this->start($event));

            if ($boost->getEndsAt() > $event->getEndsAt()) {
                throw new BadRequestException('boost.too_long');
            }

            if ($price > 0) {
                $this->wallets->record($user, WalletTransactionType::Boost, -$price, sprintf(self::PAYMENT, $reference), $event->getTitle());
            }

            $this->entityManager->persist($boost);
            $this->entityManager->persist($event->setBoostedUntil($boost->getEndsAt()));
        });
    }

    public function stop(Event $event): void
    {
        $this->entityManager->transactional(function () use ($event): void {
            $this->events->lock($event);
            $now = new DateTimeImmutable();

            foreach ($this->boosts->findUnfinished($event, $now) as $boost) {
                $amount = $boost->unusedAmount($now);

                if ($amount > 0) {
                    $this->wallets->record($boost->getUser(), WalletTransactionType::BoostRefund, $amount, sprintf(self::REFUND, $boost->getReference()), $event->getTitle());
                }

                $this->entityManager->persist($boost->stop($amount, $now));
            }

            $this->entityManager->persist($event->setBoostedUntil(null));
        });
    }

    private function start(Event $event): DateTimeImmutable
    {
        return $event->isBoosted() ? $event->getBoostedUntil() : new DateTimeImmutable();
    }
}
