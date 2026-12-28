<?php

declare(strict_types=1);

namespace App\Reservation;

use App\Entity\Event;
use App\Entity\EventReservation;
use App\Entity\User;
use App\Entity\WalletTransaction;
use App\Event\Enum\EventPayment;
use App\Event\Enum\EventReservationStatus;
use App\Helper\StringHelper;
use App\Notification\NotificationManager;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Shared\Exception\BadRequestException;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\TikoConverter;
use App\Wallet\WalletManager;
use Closure;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class ReservationPayments
{
    private const BATCH = 200;

    private const PURCHASE = '%s-P';

    private const REFUND = '%s-C';

    private const PARTIAL_REFUND = '%s-R%d';

    private const SALE = 'E%d-%s';

    private const SALE_BYTES = 3;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EventRepository $events,
        private EventReservationRepository $reservations,
        private WalletManager $wallets,
        private TikoConverter $converter,
        private NotificationManager $notifications,
    ) {
    }

    public function prepare(EventReservation $reservation, array $data): void
    {
        $event = $reservation->getEvent();
        $payment = match ($event->getPayment()) {
            EventPayment::Both => EventPayment::tryFrom((string) ($data['payment'] ?? '')) ?? EventPayment::OnSite,
            default => $event->getPayment(),
        };

        if ($payment !== EventPayment::Tiko) {
            $reservation->setPayment(EventPayment::OnSite);

            return;
        }

        $total = $this->quote($reservation);
        $expected = (string) ($data['tikoTotal'] ?? '');

        if ($expected !== '' && (int) $expected !== $total) {
            throw new BadRequestException('reservation.price_changed');
        }

        $reservation->setPayment(EventPayment::Tiko)->setTikoTotal($total);
    }

    public function charge(EventReservation $reservation): void
    {
        if ($reservation->isPaidInTikos()) {
            $this->wallets->record(
                $reservation->getUser(),
                WalletTransactionType::Purchase,
                -$reservation->getTikoTotal(),
                sprintf(self::PURCHASE, $reservation->getReference()),
                $reservation->getEvent()->getTitle(),
            );
        }
    }

    public function isRefundable(EventReservation $reservation): bool
    {
        return !$reservation->isPaidInTikos() || $reservation->getEvent()->getStartsAt() > new DateTimeImmutable();
    }

    public function transition(EventReservation $reservation, EventReservationStatus $status): void
    {
        $this->settle($reservation, function (array $payment) use ($reservation, $status): ?WalletTransaction {
            $transaction = $status->holdsPlaces() ? null : $this->refundAll($reservation, $payment);
            $this->reservations->save($reservation->setStatus($status), true);

            return $transaction;
        });
    }

    public function refund(EventReservation $reservation): void
    {
        $this->settle($reservation, fn (array $payment): ?WalletTransaction => $this->refundAll($reservation, $payment));
    }

    public function refundEvent(Event $event): void
    {
        foreach ($this->reservations->findPaidInTikos($event) as $reservation) {
            $this->refund($reservation);
        }
    }

    public function reduce(EventReservation $reservation, int $participantId, Closure $change): void
    {
        $this->settle($reservation, function (array $payment) use ($reservation, $participantId, $change): ?WalletTransaction {
            $previous = $reservation->getTikoTotal();
            $total = $reservation->getTotal();
            $change();
            $transaction = null;

            if ($previous > 0 && $total > 0 && $payment['refunded_at'] === null && $payment['paid_out_at'] === null) {
                $remaining = (int) round($previous * $reservation->getTotal() / $total);
                $transaction = $this->credit(
                    $reservation->getUser(),
                    WalletTransactionType::Refund,
                    $previous - $remaining,
                    sprintf(self::PARTIAL_REFUND, $reservation->getReference(), $participantId),
                    $reservation->getEvent(),
                );
                $reservation->setTikoTotal($remaining);
            }

            $this->reservations->save($reservation, true);

            return $transaction;
        });
    }

    public function settleAll(): void
    {
        $now = new DateTimeImmutable();

        foreach ($this->reservations->findToRefund($now, self::BATCH) as $reservation) {
            $reservation->getEvent()->isCancelled()
                ? $this->refund($reservation)
                : $this->transition($reservation, EventReservationStatus::Refused);
        }

        foreach ($this->reservations->findEventsToPayOut($now, self::BATCH) as $id) {
            $event = $this->events->find($id);

            if ($event !== null) {
                $this->payOut($event);
            }
        }
    }

    public function summary(Event $event): array
    {
        return $this->reservations->tikoSummary($event);
    }

    private function payOut(Event $event): void
    {
        $transaction = $this->entityManager->transactional(function () use ($event): ?WalletTransaction {
            $this->events->lock($event);
            $total = $this->reservations->markPaidOut($event);

            return $this->credit(
                $event->getOrganizer(),
                WalletTransactionType::Sale,
                $total,
                sprintf(self::SALE, $event->getId(), strtoupper(StringHelper::token(self::SALE_BYTES))),
                $event,
            );
        });

        $this->notify($transaction);
    }

    private function settle(EventReservation $reservation, Closure $change): void
    {
        $transaction = $this->entityManager->transactional(function () use ($reservation, $change): ?WalletTransaction {
            $payment = $this->reservations->lockPayment($reservation);

            if ($payment === null || $payment['status'] !== $reservation->getStatus()->value || (int) $payment['tiko_total'] !== $reservation->getTikoTotal()) {
                throw new BadRequestException('reservation.not_editable');
            }

            return $change($payment);
        });

        $this->notify($transaction);
    }

    private function refundAll(EventReservation $reservation, array $payment): ?WalletTransaction
    {
        if (!$reservation->isPaidInTikos() || $payment['refunded_at'] !== null || $payment['paid_out_at'] !== null) {
            return null;
        }

        $transaction = $this->credit(
            $reservation->getUser(),
            WalletTransactionType::Refund,
            $reservation->getTikoTotal(),
            sprintf(self::REFUND, $reservation->getReference()),
            $reservation->getEvent(),
        );
        $this->reservations->save($reservation->markRefunded(), true);

        return $transaction;
    }

    private function credit(User $user, WalletTransactionType $type, int $amount, string $reference, Event $event): ?WalletTransaction
    {
        if ($amount <= 0) {
            return null;
        }

        $transaction = $this->wallets->record($user, $type, $amount, $reference, $event->getTitle());

        if ($user->isDeleted()) {
            $this->wallets->close($user);

            return null;
        }

        return $transaction;
    }

    private function notify(?WalletTransaction $transaction): void
    {
        if ($transaction !== null) {
            $this->notifications->walletChanged($transaction);
        }
    }

    private function quote(EventReservation $reservation): int
    {
        $currency = $reservation->getCurrency();
        $total = 0;

        foreach ($reservation->getParticipants() as $participant) {
            $total += $this->tikos($participant->getPrice(), $currency);
        }

        foreach ($reservation->getOptions() as $option) {
            $total += $this->tikos($option->getUnitPrice(), $currency) * $option->getQuantity();
        }

        return $total - $reservation->discountOn($total, $this->tikos($reservation->getDiscountAmount(), $currency));
    }

    private function tikos(int $amount, string $currency): int
    {
        return $this->converter->convert($amount, $currency) ?? throw new BadRequestException('reservation.tikos_unavailable');
    }
}
