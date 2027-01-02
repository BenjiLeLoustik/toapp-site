<?php

declare(strict_types=1);

namespace App\User;

use App\Entity\Event;
use App\Entity\EventReservation;
use App\Entity\User;
use App\Event\EventCanceller;
use App\Event\EventManager;
use App\Helper\StringHelper;
use App\Membership\MembershipManager;
use App\Provider\Request\ServiceRequestManager;
use App\Pwa\PushDevices;
use App\Repository\EventAlertRepository;
use App\Repository\EventCollaboratorRepository;
use App\Repository\EventInvitationRepository;
use App\Repository\EventRepository;
use App\Repository\HelpFeedbackRepository;
use App\Repository\EventReservationRepository;
use App\Repository\NewsletterSubscriberRepository;
use App\Repository\ProviderReviewRepository;
use App\Repository\UserRepository;
use App\Repository\UserVoteRepository;
use App\Reservation\ReservationManager;
use App\Service\ImageStorage;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use App\Store\StoreOrderManager;
use App\Wallet\Purchase\TikoPurchaseManager;
use App\Wallet\WalletManager;
use App\Wallet\Withdrawal\PayoutAccountManager;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Security\SecurityManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class AccountEraser
{
    private const FIREWALL = 'main';

    private const EMAIL = '%s@deleted.invalid';

    private const IMAGE_DIRECTORIES = ['uploads/avatars', 'uploads/banners'];

    public function __construct(
        private UserRepository $users,
        private EventRepository $events,
        private EventAlertRepository $alerts,
        private HelpFeedbackRepository $helpFeedback,
        private EventReservationRepository $reservations,
        private EventInvitationRepository $invitations,
        private EventCollaboratorRepository $collaborators,
        private UserVoteRepository $votes,
        private ProviderReviewRepository $providerReviews,
        private NewsletterSubscriberRepository $subscribers,
        private EventManager $eventManager,
        private EventCanceller $canceller,
        private ReservationManager $reservationManager,
        private ServiceRequestManager $serviceRequests,
        private StoreOrderManager $storeOrders,
        private MembershipManager $memberships,
        private WalletManager $wallets,
        private TikoPurchaseManager $purchases,
        private PayoutAccountManager $payoutAccounts,
        private PushDevices $devices,
        private UserPasswordHasher $hasher,
        private SecurityManagerInterface $security,
        private ImageStorage $images,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function eraseOwn(User $user, string $password): void
    {
        if (!$this->hasher->isPasswordValid($user, $password)) {
            throw new BadRequestException('settings.wrong_password');
        }

        if ($user->isAdmin()) {
            throw new BadRequestException('user.admin_account');
        }

        $this->erase($user);
    }

    public function erase(User $user): void
    {
        $images = [$user->getAvatarPath(), $user->getBannerPath()];
        $email = (string) $user->getEmail();
        $name = $this->translator->translate('profile.deleted');

        $this->closeEvents($user);
        $this->closeReservations($user, $name);
        $this->serviceRequests->accountClosed($user);
        $this->storeOrders->closeAccount($user, $name);
        $this->memberships->close($user);
        $this->purchases->close($user);
        $this->wallets->close($user);
        $this->payoutAccounts->forget($user);
        $this->devices->forgetAll($user);
        $this->forget($user, $email);
        $this->security->revokeAllRememberMeTokens($user, self::FIREWALL);

        $kept = $this->events->count(['organizer' => $user]) > 0
            || $this->reservations->count(['user' => $user]) > 0
            || $this->wallets->hasHistory($user)
            || $this->purchases->hasPurchases($user)
            || $this->storeOrders->hasOrders($user);

        if ($kept) {
            $this->users->save($user->anonymize(
                $name,
                sprintf(self::EMAIL, StringHelper::token()),
                $this->hasher->hashPassword($user, StringHelper::token(32)),
            ), true);
        } else {
            $this->users->delete($user, true);
        }

        foreach (self::IMAGE_DIRECTORIES as $index => $directory) {
            $this->images->remove($images[$index], $directory);
        }
    }

    private function closeEvents(User $user): void
    {
        foreach ($this->events->findAllByOrganizer($user) as $event) {
            $this->cancel($event);

            if (!$event->isDeleted()) {
                $this->eventManager->delete($event);
            }
        }
    }

    private function cancel(Event $event): void
    {
        if (!$this->eventManager->canCancel($event) || $event->isDeleted()) {
            return;
        }

        try {
            $this->canceller->cancel($event);
        } catch (RuntimeException) {
            return;
        }
    }

    private function closeReservations(User $user, string $name): void
    {
        foreach ($this->reservations->findByUser($user) as $reservation) {
            if ($this->reservationManager->isCancellable($reservation)) {
                $this->reservationManager->cancel($reservation);
            }

            $this->anonymize($reservation, $name);
        }
    }

    private function anonymize(EventReservation $reservation, string $name): void
    {
        $reservation->setMessage(null);

        foreach ($reservation->getParticipants() as $participant) {
            $participant
                ->setFirstName($name)
                ->setLastName('')
                ->setEmail(sprintf(self::EMAIL, StringHelper::token()))
                ->setBirthDate(null);
        }

        $this->reservations->save($reservation, true);
    }

    private function forget(User $user, string $email): void
    {
        $subscriber = $this->subscribers->findOneByEmail($email);
        $entities = [
            [$this->alerts, $this->alerts->findBy(['user' => $user])],
            [$this->helpFeedback, $this->helpFeedback->findBy(['user' => $user])],
            [$this->votes, $this->votes->findBy(['author' => $user])],
            [$this->votes, $this->votes->findBy(['target' => $user])],
            [$this->providerReviews, $this->providerReviews->findBy(['author' => $user])],
            [$this->invitations, $this->invitations->findBy(['user' => $user])],
            [$this->invitations, $this->invitations->findBy(['email' => $email, 'user' => null])],
            [$this->collaborators, $this->collaborators->findBy(['user' => $user])],
            [$this->collaborators, $this->collaborators->findBy(['email' => $email, 'user' => null])],
            [$this->subscribers, $subscriber === null ? [] : [$subscriber]],
        ];

        foreach ($entities as [$repository, $items]) {
            foreach ($items as $item) {
                $repository->delete($item);
            }
        }

        $this->users->getOrm()->flush();
    }
}
