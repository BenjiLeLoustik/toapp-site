<?php

declare(strict_types=1);

namespace App\Membership;

use App\Entity\Membership;
use App\Entity\MembershipPlan;
use App\Entity\User;
use App\Notification\NotificationManager;
use App\Repository\MembershipPlanRepository;
use App\Repository\MembershipRepository;
use App\Repository\WalletRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\WalletManager;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class MembershipManager
{
    private const PAYMENT = 'MB-%s';

    private const REFUND = 'MR-%s';

    private const LATE = '-1 day';

    private const REMINDER = '+3 days';

    private const BATCH = 200;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private MembershipPlanRepository $plans,
        private MembershipRepository $memberships,
        private WalletRepository $walletRepository,
        private WalletManager $wallets,
        private NotificationManager $notifications,
    ) {
    }

    public function refundable(?Membership $membership): int
    {
        return $membership?->unusedAmount(new DateTimeImmutable()) ?? 0;
    }

    public function subscribe(User $user, int $planId, int $price): void
    {
        $this->entityManager->transactional(function () use ($user, $planId, $price): void {
            $membership = $this->lock($user);
            $plan = $this->plans->findOneBy(['id' => $planId, 'enabled' => true, 'standard' => false])
                ?? throw new NotFoundException('membership.not_found');

            if ($membership?->isActive() && $membership->isPaid() && $membership->getPlan()->getId() === $plan->getId()) {
                throw new BadRequestException('membership.already');
            }

            if ($plan->getPrice() !== $price) {
                throw new BadRequestException('membership.price_changed');
            }

            $this->refund($membership);
            $now = new DateTimeImmutable();
            $this->charge($membership ?? new Membership($user), $plan, $price, $now);
        });
        $this->memberships->syncEventFormats($user);
    }

    public function stopRenewal(User $user): void
    {
        $this->changeRenewal($user, false);
    }

    public function resumeRenewal(User $user): void
    {
        $this->changeRenewal($user, true);
    }

    public function offer(User $user, ?MembershipPlan $plan, ?DateTimeImmutable $endsAt): void
    {
        $this->entityManager->transactional(function () use ($user, $plan, $endsAt): void {
            $membership = $this->lock($user);
            $this->refund($membership);

            if ($plan !== null && !$plan->isStandard()) {
                $this->entityManager->persist(($membership ?? new Membership($user))->offer($plan, $endsAt));
            } elseif ($membership !== null) {
                $this->entityManager->remove($membership);
            }
        });
        $this->memberships->syncEventFormats($user);
    }

    public function close(User $user): void
    {
        $this->offer($user, null, null);
    }

    public function process(): void
    {
        foreach ($this->memberships->findDue(new DateTimeImmutable(), self::BATCH) as $membership) {
            $this->renew($membership);
        }

        foreach ($this->memberships->findToRemind(new DateTimeImmutable(self::REMINDER), self::BATCH) as $membership) {
            $this->remind($membership);
        }

        $this->memberships->syncEventFormats();
    }

    private function renew(Membership $due): void
    {
        $user = $due->getUser();
        $plan = $due->getPlan();
        $renewed = $this->entityManager->transactional(function () use ($user): ?bool {
            $membership = $this->lock($user);
            $now = new DateTimeImmutable();

            if ($membership === null || $membership->getEndsAt() === null || $membership->getEndsAt() > $now) {
                return null;
            }

            $plan = $membership->getPlan();
            $price = min($membership->getPrice(), $plan->getPrice());

            if (!$membership->isRenewing() || $user->isBlocked() || $this->wallets->balance($user) < $price) {
                $this->entityManager->remove($membership);

                return false;
            }

            $start = $membership->getEndsAt() > $now->modify(self::LATE) ? $membership->getEndsAt() : $now;
            $this->charge($membership, $plan, $price, $start);

            return true;
        });

        if ($renewed === true) {
            $this->notifications->membershipRenewed($due);
        } elseif ($renewed === false) {
            $this->notifications->membershipEnded($user, $plan);
        }
    }

    private function remind(Membership $membership): void
    {
        $price = min($membership->getPrice(), $membership->getPlan()->getPrice());

        if ($this->wallets->balance($membership->getUser()) >= $price) {
            return;
        }

        $this->memberships->save($membership->markReminded(), true);
        $this->notifications->membershipUnfunded($membership, $price);
    }

    private function changeRenewal(User $user, bool $renewing): void
    {
        $this->entityManager->transactional(function () use ($user, $renewing): void {
            $membership = $this->lock($user);

            if ($membership === null || !$membership->isActive() || !$membership->isPaid()) {
                throw new NotFoundException('membership.not_found');
            }

            $this->entityManager->persist($membership->setRenewing($renewing));
        });
    }

    private function lock(User $user): ?Membership
    {
        $this->walletRepository->lockUser($user);
        $membership = $this->memberships->findOneByUser($user);

        if ($membership !== null) {
            $this->entityManager->refresh($membership);
        }

        return $membership;
    }

    private function charge(Membership $membership, MembershipPlan $plan, int $price, DateTimeImmutable $startsAt): void
    {
        $reference = $this->wallets->reference();

        if ($price > 0) {
            $this->wallets->record($membership->getUser(), WalletTransactionType::Membership, -$price, sprintf(self::PAYMENT, $reference), $plan->translate()?->getName());
        }

        $this->entityManager->persist($membership->pay($plan, $price, $reference, $startsAt, $this->nextMonth($startsAt)));
    }

    private function refund(?Membership $membership): void
    {
        $amount = $this->refundable($membership);

        if ($amount > 0) {
            $this->wallets->record($membership->getUser(), WalletTransactionType::MembershipRefund, $amount, sprintf(self::REFUND, $membership->getReference()), $membership->getPlan()->translate()?->getName());
        }
    }

    private function nextMonth(DateTimeImmutable $date): DateTimeImmutable
    {
        $month = $date->modify('first day of next month');

        return $month->setDate((int) $month->format('Y'), (int) $month->format('n'), min((int) $date->format('j'), (int) $month->format('t')));
    }
}
