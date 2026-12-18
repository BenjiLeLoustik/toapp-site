<?php

declare(strict_types=1);

namespace App\Dashboard\Task;

use App\Access\Enum\AdminPermission;
use App\Contact\Enum\ContactStatus;
use App\Dashboard\Task\Enum\AdminTaskActivityType;
use App\Dashboard\Task\Enum\AdminTaskPriority;
use App\Entity\AdminTask;
use App\Entity\ContactMessage;
use App\Entity\EventReport;
use App\Entity\User;
use App\Entity\UserReport;
use App\Event\Report\Enum\ReportStatus;
use App\Repository\AdminTaskRepository;
use App\Repository\ContactMessageRepository;
use App\Repository\EventReportRepository;
use App\Repository\UserReportRepository;
use App\Repository\UserRepository;
use DateTimeImmutable;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class AutomaticTasks
{
    public const EVENT_REPORT = 'event_report';

    public const MEMBER_REPORT = 'member_report';

    public const CONTACT = 'contact';

    private const DOMAIN = 'admin_messages';

    private const TITLE_LENGTH = 150;

    private const DESCRIPTION_LENGTH = 1000;

    private const SOURCES = [
        self::EVENT_REPORT => [AdminPermission::Reports, AdminTaskPriority::High, '+2 days'],
        self::MEMBER_REPORT => [AdminPermission::MemberReports, AdminTaskPriority::Normal, '+3 days'],
        self::CONTACT => [AdminPermission::Contacts, AdminTaskPriority::Normal, '+3 days'],
    ];

    public function __construct(
        private AdminTaskRepository $tasks,
        private UserRepository $users,
        private EventReportRepository $eventReports,
        private UserReportRepository $memberReports,
        private ContactMessageRepository $contacts,
        private RoutingManagerInterface $routing,
        private TranslationManagerInterface $translator,
        private TaskStatusManager $statuses,
        private TaskActivityLog $activities,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function eventReport(EventReport $report): void
    {
        $this->create(self::EVENT_REPORT, $report->getId(), 'admin_report_show', [
            'event' => $report->getEventTitle(),
            'reason' => $this->text($report->getReason()->label(), [], 'messages'),
        ], $report->getMessage());
    }

    public function memberReport(UserReport $report): void
    {
        $target = $report->getTarget();

        $this->create(self::MEMBER_REPORT, $report->getId(), 'admin_member_report_show', [
            'member' => $target?->getFullName() ?: (string) $target?->getEmail(),
            'reason' => $this->text($report->getReason()->label(), [], 'messages'),
        ], $report->getMessage());
    }

    public function contact(ContactMessage $message): void
    {
        $this->create(self::CONTACT, $message->getId(), 'admin_contact_show', [
            'name' => $message->getName(),
        ], $message->getMessage());
    }

    public function sync(): void
    {
        $closed = null;

        foreach ($this->tasks->findOpenAutomatic() as $task) {
            if ($this->isSourceClosed($task)) {
                $closed ??= $this->statuses->defaultClosed();
                $from = $task->getStatus()?->getName();

                $this->tasks->save($task->setStatus($closed));
                $this->activities->record($task, AdminTaskActivityType::Status, null, [
                    'from' => $from,
                    'to' => $closed->getName(),
                    'color' => $closed->getColor(),
                    'automatic' => true,
                ]);
            }
        }

        if ($closed !== null) {
            $this->entityManager->flush();
        }
    }

    private function create(string $source, ?int $id, string $route, array $parameters, ?string $details): void
    {
        if ($id === null || $this->tasks->findOneBySource($source, $id) !== null) {
            return;
        }

        [$permission, $priority, $delay] = self::SOURCES[$source];
        $title = $this->text('task.automatic.' . $source, $parameters);
        $details = trim((string) $details);

        $task = (new AdminTask())
            ->setTitle(mb_substr($title, 0, self::TITLE_LENGTH))
            ->setDescription($details === '' ? null : mb_substr($details, 0, self::DESCRIPTION_LENGTH))
            ->setPriority($priority)
            ->setStatus($this->statuses->defaultOpen())
            ->setDueAt(new DateTimeImmutable($delay . ' midnight'))
            ->setAssignees($this->admins($permission))
            ->linkTo($source, $id, $this->routing->generate($route, ['id' => $id]));

        $this->tasks->save($task);
        $this->activities->record($task, AdminTaskActivityType::Automatic, null, ['source' => $source]);
        $this->entityManager->flush();
    }

    private function admins(AdminPermission $permission): array
    {
        return array_values(array_filter(
            $this->users->findAdmins(),
            static fn (User $user): bool => !$user->isBlocked() && !$user->isDeleted()
                && $user->getAdminRole()?->grants($permission) === true,
        ));
    }

    private function isSourceClosed(AdminTask $task): bool
    {
        $id = (int) $task->getSourceId();

        return match ($task->getSource()) {
            self::EVENT_REPORT => !in_array($this->eventReports->find($id)?->getStatus(), [ReportStatus::Pending, ReportStatus::InProgress], true),
            self::MEMBER_REPORT => $this->memberReports->find($id)?->getStatus()->isClosed() ?? true,
            self::CONTACT => ($this->contacts->find($id)?->getStatus() ?? ContactStatus::Closed) === ContactStatus::Closed,
            default => false,
        };
    }

    private function text(string $key, array $parameters = [], string $domain = self::DOMAIN): string
    {
        return $this->translator->translate($key, $parameters, $domain, $this->translator->getDefaultLocale());
    }
}
