<?php

declare(strict_types=1);

namespace App\User;

use App\Entity\Event;
use App\Entity\EventAlert;
use App\Entity\EventReservation;
use App\Entity\EventReservationParticipant;
use App\Entity\HelpFeedback;
use App\Entity\Membership;
use App\Entity\StoreOrder;
use App\Entity\StoreOrderItem;
use App\Entity\TikoPurchase;
use App\Entity\TikoWithdrawal;
use App\Entity\User;
use App\Entity\UserVote;
use App\Entity\WalletTransaction;
use App\Repository\EventAlertRepository;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Repository\HelpFeedbackRepository;
use App\Repository\MembershipRepository;
use App\Repository\NewsletterSubscriberRepository;
use App\Repository\StoreOrderRepository;
use App\Repository\TikoPurchaseRepository;
use App\Repository\TikoWithdrawalRepository;
use App\Repository\UserVoteRepository;
use App\Repository\WalletTransactionRepository;
use App\Store\ShippingAddressManager;
use App\Wallet\WalletManager;
use DateTimeInterface;
use NeoPHP\Component\Http\Response\Response;

class AccountExport
{
    private const FILE_NAME = 'my-data-%s.json';

    public function __construct(
        private EventRepository $events,
        private EventReservationRepository $reservations,
        private UserVoteRepository $votes,
        private NewsletterSubscriberRepository $subscribers,
        private WalletManager $wallets,
        private WalletTransactionRepository $transactions,
        private TikoPurchaseRepository $purchases,
        private TikoWithdrawalRepository $withdrawals,
        private StoreOrderRepository $orders,
        private ShippingAddressManager $addresses,
        private EventAlertRepository $alerts,
        private HelpFeedbackRepository $helpFeedback,
        private MembershipRepository $memberships,
    ) {
    }

    public function response(User $user): Response
    {
        return new Response(
            json_encode($this->data($user), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => sprintf('attachment; filename="%s"', sprintf(self::FILE_NAME, date('Y-m-d'))),
                'Cache-Control' => 'no-store',
            ],
        );
    }

    private function data(User $user): array
    {
        return [
            'exportedAt' => date(DATE_ATOM),
            'account' => [
                'email' => $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'location' => $user->getLocation(),
                'country' => $user->getCountryCode(),
                'bio' => $user->getBio(),
                'attendanceVisible' => $user->isAttendanceVisible(),
                'preferences' => $user->getPreferences(),
                'createdAt' => $this->date($user->getCreatedAt()),
                'termsAcceptedAt' => $this->date($user->getTermsAcceptedAt()),
                'newsletter' => $this->subscribers->findOneByEmail((string) $user->getEmail())?->isSubscribed() ?? false,
            ],
            'events' => array_map($this->event(...), $this->events->findByOrganizer($user)),
            'reservations' => array_map($this->reservation(...), $this->reservations->findByUser($user)),
            'alerts' => array_map(fn (EventAlert $alert): array => [
                'name' => $alert->getName(),
                'keywords' => $alert->getKeywords(),
                'city' => $alert->getLocality()?->getName(),
                'radius' => $alert->getRadius(),
                'createdAt' => $this->date($alert->getCreatedAt()),
            ], $this->alerts->findByUser($user)),
            'helpFeedback' => array_map(fn (HelpFeedback $feedback): array => [
                'article' => $feedback->getArticle()?->translate()?->getTitle(),
                'helpful' => $feedback->isHelpful(),
                'comment' => $feedback->getComment(),
                'createdAt' => $this->date($feedback->getCreatedAt()),
            ], $this->helpFeedback->findBy(['user' => $user])),
            'membership' => $this->membership($this->memberships->findOneByUser($user)),
            'wallet' => [
                'balance' => $this->wallets->balance($user),
                'transactions' => array_map($this->transaction(...), $this->transactions->createHistoryQuery($user)->getResult()),
                'purchases' => array_map($this->purchase(...), $this->purchases->findBy(['user' => $user], ['id' => 'DESC'])),
                'withdrawals' => array_map($this->withdrawal(...), $this->withdrawals->findBy(['user' => $user], ['id' => 'DESC'])),
            ],
            'store' => [
                'address' => $this->addresses->get($user) === null ? null : $this->addresses->data($user),
                'orders' => array_map($this->order(...), $this->orders->findBy(['user' => $user], ['id' => 'DESC'])),
            ],
            'reviewsWritten' => array_map(
                fn (UserVote $vote): array => $this->vote($vote, $vote->getTarget()),
                $this->votes->findBy(['author' => $user]),
            ),
            'reviewsReceived' => array_map(
                fn (UserVote $vote): array => $this->vote($vote, $vote->getAuthor()),
                $this->votes->findBy(['target' => $user]),
            ),
        ];
    }

    private function membership(?Membership $membership): ?array
    {
        return $membership === null ? null : [
            'plan' => $membership->getPlan()?->translate()?->getName(),
            'price' => $membership->getPrice(),
            'renewing' => $membership->isRenewing(),
            'startsAt' => $this->date($membership->getStartsAt()),
            'endsAt' => $this->date($membership->getEndsAt()),
        ];
    }

    private function event(Event $event): array
    {
        return [
            'title' => $event->getTitle(),
            'description' => $event->getDescription(),
            'status' => $event->getStatus()->value,
            'access' => $event->getAccess()->value,
            'startsAt' => $this->date($event->getStartsAt()),
            'endsAt' => $this->date($event->getEndsAt()),
            'venue' => $event->getVenueName(),
            'address' => $event->getPostalAddress(),
            'createdAt' => $this->date($event->getCreatedAt()),
        ];
    }

    private function reservation(EventReservation $reservation): array
    {
        return [
            'reference' => $reservation->getReference(),
            'event' => $reservation->getEvent()->getTitle(),
            'status' => $reservation->getStatus()->value,
            'total' => $reservation->getTotal(),
            'currency' => $reservation->getCurrency(),
            'payment' => $reservation->getPayment()->value,
            'tikoTotal' => $reservation->getTikoTotal(),
            'message' => $reservation->getMessage(),
            'createdAt' => $this->date($reservation->getCreatedAt()),
            'participants' => array_map(fn (EventReservationParticipant $participant): array => [
                'firstName' => $participant->getFirstName(),
                'lastName' => $participant->getLastName(),
                'email' => $participant->getEmail(),
                'birthDate' => $participant->getBirthDate()?->format('Y-m-d'),
                'ticket' => $participant->getTicketName(),
                'checkedInAt' => $this->date($participant->getCheckedInAt()),
            ], iterator_to_array($reservation->getParticipants(), false)),
        ];
    }

    private function transaction(WalletTransaction $transaction): array
    {
        return [
            'reference' => $transaction->getReference(),
            'type' => $transaction->getType()->value,
            'amount' => $transaction->getAmount(),
            'balanceAfter' => $transaction->getBalanceAfter(),
            'reason' => $transaction->getReason(),
            'createdAt' => $this->date($transaction->getCreatedAt()),
        ];
    }

    private function purchase(TikoPurchase $purchase): array
    {
        return [
            'reference' => $purchase->getReference(),
            'tikos' => $purchase->getTikos(),
            'price' => $purchase->getPrice(),
            'currency' => $purchase->getCurrency(),
            'status' => $purchase->getStatus()->value,
            'refunded' => $purchase->getRefunded(),
            'dispute' => $purchase->getDispute()?->value,
            'reversedTikos' => $purchase->getReversedTikos(),
            'createdAt' => $this->date($purchase->getCreatedAt()),
            'paidAt' => $this->date($purchase->getPaidAt()),
        ];
    }

    private function withdrawal(TikoWithdrawal $withdrawal): array
    {
        return [
            'reference' => $withdrawal->getReference(),
            'tikos' => $withdrawal->getTikos(),
            'fee' => $withdrawal->getFee(),
            'amount' => $withdrawal->getAmount(),
            'currency' => $withdrawal->getCurrency(),
            'status' => $withdrawal->getStatus()->value,
            'note' => $withdrawal->getNote(),
            'createdAt' => $this->date($withdrawal->getCreatedAt()),
            'decidedAt' => $this->date($withdrawal->getDecidedAt()),
        ];
    }

    private function order(StoreOrder $order): array
    {
        return [
            'reference' => $order->getReference(),
            'status' => $order->getStatus()->value,
            'items' => array_map(static fn (StoreOrderItem $item): array => [
                'name' => $item->getName(),
                'options' => $item->getOptions(),
                'quantity' => $item->getQuantity(),
                'unitPrice' => $item->getUnitPrice(),
                'originalPrice' => $item->getOriginalPrice(),
            ], iterator_to_array($order->getItems(), false)),
            'coupon' => $order->getCouponCode(),
            'discount' => $order->getDiscount(),
            'shippingPrice' => $order->getShippingPrice(),
            'total' => $order->getTotal(),
            'recipient' => $order->getAddressLines(),
            'country' => $order->getCountryCode(),
            'phone' => $order->getPhone(),
            'comment' => $order->getComment(),
            'carrier' => $order->getCarrier(),
            'trackingNumber' => $order->getTrackingNumber(),
            'digitalContent' => $order->getDigitalContent(),
            'createdAt' => $this->date($order->getCreatedAt()),
            'shippedAt' => $this->date($order->getShippedAt()),
            'deliveredAt' => $this->date($order->getDeliveredAt()),
            'cancelledAt' => $this->date($order->getCancelledAt()),
        ];
    }

    private function vote(UserVote $vote, ?User $other): array
    {
        return [
            'type' => $vote->getType()->value,
            'rating' => $vote->getRating(),
            'event' => $vote->getEvent()?->getTitle(),
            'comment' => $vote->getComment(),
            'member' => $other?->getFullName(),
            'createdAt' => $this->date($vote->getCreatedAt()),
        ];
    }

    private function date(?DateTimeInterface $date): ?string
    {
        return $date?->format(DATE_ATOM);
    }
}
