<?php

declare(strict_types=1);

namespace App\Wallet\Purchase;

use App\Entity\TikoPurchase;
use App\Entity\WalletTransaction;
use App\Notification\NotificationManager;
use App\Payment\Enum\PaymentMode;
use App\Repository\TikoPurchaseRepository;
use App\Shared\Exception\AppException;
use App\Wallet\Enum\WalletTransactionType;
use App\Wallet\Purchase\Enum\DisputeStatus;
use App\Wallet\WalletManager;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class PurchaseReversals
{
    public const EVENTS = [self::REFUND_EVENT, ...self::DISPUTE_EVENTS];

    private const REFUND_EVENT = 'charge.refunded';

    private const DISPUTE_EVENTS = [
        'charge.dispute.created',
        'charge.dispute.funds_withdrawn',
        'charge.dispute.funds_reinstated',
        'charge.dispute.closed',
    ];

    private const REFERENCE = '%s-A%d';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private TikoPurchaseRepository $purchases,
        private TikoPurchaseManager $manager,
        private WalletManager $wallets,
        private NotificationManager $notifications,
    ) {
    }

    public function handle(array $event): bool
    {
        $type = (string) ($event['type'] ?? '');
        $object = $event['data']['object'] ?? null;
        $payment = is_array($object) ? ($object['payment_intent'] ?? null) : null;

        if (!in_array($type, self::EVENTS, true) || !is_string($payment)) {
            return true;
        }

        $live = (bool) ($event['livemode'] ?? false);

        try {
            $purchase = $this->purchases->findOneByPayment($payment) ?? $this->manager->locate(PaymentMode::of($live), $payment);
        } catch (AppException) {
            return false;
        }

        if ($purchase === null || $purchase->isLive() !== $live) {
            return true;
        }

        if (!$purchase->isPaid()) {
            return false;
        }

        $this->process($purchase, $type, $object);

        return true;
    }

    private function process(TikoPurchase $purchase, string $type, array $object): void
    {
        $transaction = null;
        $changed = $this->entityManager->transactional(function () use ($purchase, $type, $object, &$transaction): bool {
            $this->purchases->lock($purchase);

            if (!$this->register($purchase, $type, $object)) {
                return false;
            }

            $transaction = $this->settle($purchase);
            $this->purchases->save($purchase);

            return true;
        });

        if (!$changed) {
            return;
        }

        if ($transaction !== null) {
            $this->notifications->walletChanged($transaction);
        }

        $deadline = $object['evidence_details']['due_by'] ?? null;
        $this->notifications->purchaseReversed(
            $purchase,
            $type === self::REFUND_EVENT ? 'refunded' : (string) $purchase->getDispute()?->value,
            $this->wallets->balance($purchase->getUser()),
            is_int($deadline) && $purchase->getDispute() === DisputeStatus::Open ? new DateTimeImmutable('@' . $deadline) : null,
        );
    }

    private function register(TikoPurchase $purchase, string $type, array $object): bool
    {
        $sameCurrency = strtoupper((string) ($object['currency'] ?? '')) === $purchase->getCurrency();

        if ($type === self::REFUND_EVENT) {
            return $sameCurrency && $purchase->registerRefund((int) ($object['amount_refunded'] ?? 0));
        }

        $status = DisputeStatus::fromStripe((string) ($object['status'] ?? ''));

        return $status !== null && $purchase->registerDispute($status, $sameCurrency ? (int) ($object['amount'] ?? 0) : $purchase->getPrice());
    }

    private function settle(TikoPurchase $purchase): ?WalletTransaction
    {
        $difference = $purchase->getTikosToReverse() - $purchase->getReversedTikos();

        if ($difference === 0 || $purchase->getUser()->isDeleted()) {
            return null;
        }

        $purchase->reverse($difference);

        return $this->wallets->record(
            $purchase->getUser(),
            $difference > 0 ? WalletTransactionType::TopupReversal : WalletTransactionType::TopupReturn,
            -$difference,
            sprintf(self::REFERENCE, $purchase->getReference(), $purchase->getReversals()),
        );
    }
}
