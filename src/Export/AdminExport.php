<?php

declare(strict_types=1);

namespace App\Export;

use App\Event\Enum\EventReservationStatus;
use App\Helper\MoneyHelper;
use App\Repository\EventReservationRepository;
use App\Repository\NewsletterSubscriberRepository;
use App\Repository\UserRepository;
use App\Service\FormatContext;
use App\Shared\Translation\EnumTranslator;
use App\Wallet\TikoFormatter;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class AdminExport
{
    private const DATE_FORMAT = 'Y-m-d H:i';

    private const DEFAULT_DECIMALS = 2;

    public function __construct(
        private UserRepository $users,
        private EventReservationRepository $reservations,
        private NewsletterSubscriberRepository $subscribers,
        private CsvExporter $csv,
        private FormatContext $format,
        private WebsiteContext $website,
        private EnumTranslator $enums,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function members(string $query, string $filter): Response
    {
        $rows = [];

        foreach ($this->users->createSearchQuery($query, $filter)->getResult() as $user) {
            $rows[] = [
                $user->getId(),
                $user->getLastName(),
                $user->getFirstName(),
                $user->getEmail(),
                $user->getLocation(),
                $user->getCountryCode(),
                $user->getAdminRole()?->translate()?->getName() ?? $this->text('user.role.member'),
                $this->text($user->isBlocked() ? 'user.state.blocked' : 'user.state.active'),
                $this->date($user->getCreatedAt()),
            ];
        }

        return $this->csv->response('members', $this->headers('id', 'last_name', 'first_name', 'email', 'location', 'country', 'role', 'status', 'created'), $rows);
    }

    public function reservations(string $query, ?EventReservationStatus $status): Response
    {
        $rows = [];

        foreach ($this->reservations->createSearchQuery($query, $status)->getResult() as $reservation) {
            $event = $reservation->getEvent();
            $rows[] = [
                $reservation->getReference(),
                $event->getTitle(),
                $this->date($event->getStartsAt()),
                $reservation->getUser()->getFullName(),
                $reservation->getUser()->getEmail(),
                count($reservation->getParticipants()),
                $this->amount($reservation->getTotal(), $reservation->getCurrency()),
                $reservation->getCurrency(),
                $this->enums->translate($reservation->getPayment()),
                $reservation->isPaidInTikos() ? MoneyHelper::fromMinor($reservation->getTikoTotal(), TikoFormatter::DECIMALS) : null,
                $this->enums->translate($reservation->getStatus()),
                $this->date($reservation->getCreatedAt()),
            ];
        }

        return $this->csv->response('reservations', $this->headers('reference', 'event', 'event_date', 'member', 'email', 'participants', 'total', 'currency', 'payment', 'tikos', 'status', 'booked'), $rows);
    }

    public function subscribers(string $query, string $filter): Response
    {
        $rows = [];

        foreach ($this->subscribers->createSearchQuery($query, $filter)->getResult() as $subscriber) {
            $rows[] = [
                $subscriber->getEmail(),
                $subscriber->getLocale(),
                $this->text('subscriber.state.' . ($subscriber->isSubscribed() ? 'active' : 'unsubscribed')),
                $this->date($subscriber->getCreatedAt()),
                $this->date($subscriber->getUnsubscribedAt()),
            ];
        }

        return $this->csv->response('subscribers', $this->headers('email', 'locale', 'status', 'subscribed', 'unsubscribed'), $rows);
    }

    private function headers(string ...$names): array
    {
        return array_map(fn (string $name): string => $this->text('export.' . $name), $names);
    }

    private function text(string $key): string
    {
        return $this->translator->translate($key, [], 'admin_messages');
    }

    private function amount(int $amount, string $currency): string
    {
        return MoneyHelper::fromMinor($amount, $this->website->findCurrency($currency)?->getDecimals() ?? self::DEFAULT_DECIMALS);
    }

    private function date(?DateTimeImmutable $date): ?string
    {
        return $this->format->toDisplay($date)?->format(self::DATE_FORMAT);
    }
}
