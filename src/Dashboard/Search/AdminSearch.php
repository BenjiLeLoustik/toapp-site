<?php

declare(strict_types=1);

namespace App\Dashboard\Search;

use App\Access\Enum\AdminPermission;
use App\Entity\ContactMessage;
use App\Entity\Event;
use App\Entity\EventReport;
use App\Entity\EventReservation;
use App\Entity\StoreOrder;
use App\Entity\User;
use App\Entity\UserReport;
use App\Repository\ContactMessageRepository;
use App\Repository\EventReportRepository;
use App\Repository\EventRepository;
use App\Repository\EventReservationRepository;
use App\Repository\StoreOrderRepository;
use App\Repository\UserReportRepository;
use App\Repository\UserRepository;
use App\Service\FormatContext;
use NeoPHP\Package\Orm\Query\QueryBuilder;
use NeoPHP\Package\Security\SecurityManagerInterface;

class AdminSearch
{
    public const MIN_LENGTH = 2;

    private const LIMIT = 5;

    public function __construct(
        private UserRepository $users,
        private EventRepository $events,
        private EventReservationRepository $reservations,
        private EventReportRepository $reports,
        private UserReportRepository $memberReports,
        private ContactMessageRepository $contacts,
        private StoreOrderRepository $orders,
        private SecurityManagerInterface $security,
        private FormatContext $format,
    ) {
    }

    public function search(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < self::MIN_LENGTH) {
            return [];
        }

        $groups = [
            'reservations' => [AdminPermission::Reservations, fn (): QueryBuilder => $this->reservations->createSearchQuery($query, null), $this->reservation(...)],
            'store_orders' => [AdminPermission::StoreOrders, fn (): QueryBuilder => $this->orders->createSearchQuery($query, null), $this->order(...)],
            'users' => [AdminPermission::Users, fn (): QueryBuilder => $this->users->createSearchQuery($query, ''), $this->user(...)],
            'events' => [AdminPermission::Events, fn (): QueryBuilder => $this->events->createSearchQuery($query, null), $this->event(...)],
            'reports' => [AdminPermission::Reports, fn (): QueryBuilder => $this->reports->createSearchQuery($query, null), $this->report(...)],
            'member_reports' => [AdminPermission::MemberReports, fn (): QueryBuilder => $this->memberReports->createSearchQuery($query, null), $this->memberReport(...)],
            'contacts' => [AdminPermission::Contacts, fn (): QueryBuilder => $this->contacts->createSearchQuery($query, null, null), $this->contact(...)],
        ];

        $results = [];

        foreach ($groups as $name => [$permission, $builder, $map]) {
            if (!$this->security->isGranted($permission->value)) {
                continue;
            }

            $rows = $builder()->setMaxResults(self::LIMIT + 1)->getResult();

            if ($rows === []) {
                continue;
            }

            $results[$name] = [
                'icon' => $permission->icon(),
                'route' => $permission->route(),
                'more' => count($rows) > self::LIMIT,
                'items' => array_map($map, array_slice($rows, 0, self::LIMIT)),
            ];
        }

        return $results;
    }

    private function reservation(EventReservation $reservation): array
    {
        return [
            'label' => $reservation->getReference(),
            'meta' => implode(' · ', array_filter([$reservation->getEvent()?->getTitle(), $this->name($reservation->getUser())])),
            'route' => 'admin_reservation_show',
            'id' => $reservation->getId(),
        ];
    }

    private function order(StoreOrder $order): array
    {
        return [
            'label' => $order->getReference(),
            'meta' => $this->name($order->getUser()),
            'route' => 'admin_store_order_show',
            'id' => $order->getId(),
        ];
    }

    private function user(User $user): array
    {
        return [
            'label' => $this->name($user),
            'meta' => (string) $user->getEmail(),
            'route' => 'admin_user_show',
            'id' => $user->getId(),
        ];
    }

    private function event(Event $event): array
    {
        return [
            'label' => $event->getTitle(),
            'meta' => implode(' · ', array_filter([
                $event->getCityName(),
                $event->getStartsAt() === null ? null : $this->format->format($event->getStartsAt(), 'medium', 'none'),
            ])),
            'route' => 'admin_event_show',
            'id' => $event->getId(),
        ];
    }

    private function report(EventReport $report): array
    {
        return [
            'label' => $report->getEventTitle(),
            'meta' => (string) $report->getEmail(),
            'route' => 'admin_report_show',
            'id' => $report->getId(),
        ];
    }

    private function memberReport(UserReport $report): array
    {
        return [
            'label' => $this->name($report->getTarget()),
            'meta' => $this->name($report->getReporter()),
            'route' => 'admin_member_report_show',
            'id' => $report->getId(),
        ];
    }

    private function contact(ContactMessage $message): array
    {
        return [
            'label' => $message->getName(),
            'meta' => $message->getEmail(),
            'route' => 'admin_contact_show',
            'id' => $message->getId(),
        ];
    }

    private function name(?User $user): string
    {
        return $user === null ? '' : ($user->getFullName() ?: (string) $user->getEmail());
    }
}
