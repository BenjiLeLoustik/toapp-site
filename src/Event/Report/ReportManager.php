<?php

declare(strict_types=1);

namespace App\Event\Report;

use App\Dashboard\Task\AutomaticTasks;
use App\Entity\Event;
use App\Entity\EventReport;
use App\Entity\EventReportMessage;
use App\Entity\User;
use App\Event\EventCanceller;
use App\Event\EventManager;
use App\Event\Report\Enum\ReportDecision;
use App\Event\Report\Enum\ReportParty;
use App\Event\Report\Enum\ReportReason;
use App\Notification\NotificationManager;
use App\Repository\EventReportRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use App\User\UserManager;
use DateTimeImmutable;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ReportManager
{
    private const DAILY_LIMIT = 10;

    public function __construct(
        private EventReportRepository $reports,
        private EventManager $events,
        private EventCanceller $canceller,
        private UserManager $users,
        private NotificationManager $notifications,
        private TranslationManagerInterface $translator,
        #[Autowire(config: 'framework.app.secret')]
        private string $secret,
        private AutomaticTasks $automaticTasks,
    ) {
    }

    public function get(int $id): EventReport
    {
        return $this->reports->find($id) ?? throw new NotFoundException('report.not_found');
    }

    public function submit(Event $event, array $data, ?User $reporter, ?string $ip): void
    {
        if ($reporter !== null && $event->getOrganizer()?->getId() === $reporter->getId()) {
            throw new BadRequestException('report.own_event');
        }

        if ($reporter !== null && $this->reports->hasOpen($event, $reporter)) {
            throw new BadRequestException('report.already_sent');
        }

        $hash = $ip === null ? null : hash_hmac('sha256', $ip, $this->secret);

        if ($hash !== null && $this->reports->countSince($hash, new DateTimeImmutable('-1 day')) >= self::DAILY_LIMIT) {
            throw new BadRequestException('report.too_many');
        }

        $report = (new EventReport())
            ->setEvent($event)
            ->setReporter($reporter)
            ->setEmail($reporter?->getEmail() ?? (string) $data['email'])
            ->setReason(ReportReason::from($data['reason']))
            ->setMessage($data['message'] ?? null)
            ->setSourceHash($hash);

        $this->reports->save($report, true);
        $this->notifications->reportReceived($report);
        $this->automaticTasks->eventReport($report);
    }

    public function isCancellable(EventReport $report): bool
    {
        return $report->getEvent() !== null && $this->events->canCancel($report->getEvent());
    }

    public function isBlockable(EventReport $report): bool
    {
        $organizer = $report->getOrganizer();

        return $organizer !== null && !$organizer->isBlocked() && !$this->users->isCurrent($organizer)
            && $this->users->isManageable($organizer);
    }

    public function contact(EventReport $report, ReportParty $party, string $content, ?User $author): void
    {
        if ($party === ReportParty::Organizer && $report->getOrganizer() === null) {
            throw new BadRequestException('report.no_organizer');
        }

        $sent = $party === ReportParty::Team || $this->notifications->reportMessage($report, $party, $content);
        $this->record($report->start(), $party, $content, $author, sent: $sent);
        $this->reports->save($report, true);

        if (!$sent) {
            throw new RuntimeException('report.message_not_sent');
        }
    }

    public function decide(EventReport $report, array $data, ?User $author): void
    {
        $this->assertOpen($report);

        $decision = ReportDecision::from($data['decision']);
        $blocked = (bool) ($data['blockOrganizer'] ?? false);
        $others = ($data['applyToAll'] ?? false) ? $this->reports->findOthersOpen($report) : [];
        $failure = $this->enforce($report, $decision, $blocked);

        foreach ([$report, ...$others] as $item) {
            $this->record($item->close($decision, $author), ReportParty::Team, '', $author, $decision);
            $this->reports->save($item);
        }

        $this->reports->save($report, true);
        $sent = true;

        if ($data['notifyReporter'] ?? false) {
            $notified = [];

            foreach ([$report, ...$others] as $item) {
                if (!isset($notified[$item->getEmail()])) {
                    $notified[$item->getEmail()] = true;
                    $extra = $item === $report ? ($data['reporterMessage'] ?? null) : null;
                    $sent = $this->notify($item, ReportParty::Reporter, $decision, $extra, false, $author) && $sent;
                }
            }
        }

        if (($data['notifyOrganizer'] ?? false) && $report->getOrganizer() !== null) {
            $sent = $this->notify($report, ReportParty::Organizer, $decision, $data['organizerMessage'] ?? null, $blocked, $author) && $sent;
        }

        $this->reports->save($report, true);

        if ($failure !== null) {
            throw $failure;
        }

        if (!$sent) {
            throw new RuntimeException('report.decision_not_sent');
        }
    }

    public function reopen(EventReport $report, ?User $author): void
    {
        if (!$report->isClosed()) {
            throw new BadRequestException('report.already_open');
        }

        $this->record($report->reopen(), ReportParty::Team, '', $author);
        $this->reports->save($report, true);
    }

    public function notice(EventReport $report, ReportParty $party, ReportDecision $decision): string
    {
        return $this->translator->translate('email.report.decision.' . $party->value . '.' . $decision->value, [
            'event' => $report->getEventTitle(),
            'reason' => $this->translator->translate($report->getReason()->label()),
        ]);
    }

    private function enforce(EventReport $report, ReportDecision $decision, bool $block): ?RuntimeException
    {
        $failure = null;

        if ($decision === ReportDecision::Cancelled) {
            if (!$this->isCancellable($report)) {
                throw new BadRequestException('event.not_cancellable');
            }

            try {
                $this->canceller->cancel($report->getEvent(), true);
            } catch (RuntimeException $exception) {
                $failure = $exception;
            }
        }

        if ($block && $this->isBlockable($report)) {
            $this->users->block($report->getOrganizer());
        }

        return $failure;
    }

    private function notify(EventReport $report, ReportParty $party, ReportDecision $decision, ?string $extra, bool $blocked, ?User $author): bool
    {
        $notice = implode("\n\n", array_filter([
            $this->notice($report, $party, $decision),
            $blocked ? $this->translator->translate('email.report.blocked') : '',
        ]));
        $content = implode("\n\n", array_filter([$notice, trim((string) $extra)]));
        $sent = $this->notifications->reportMessage($report, $party, trim((string) $extra), $notice);
        $this->record($report, $party, $content, $author, $decision, $sent);

        return $sent;
    }

    private function record(
        EventReport $report,
        ReportParty $party,
        string $content,
        ?User $author,
        ?ReportDecision $decision = null,
        bool $sent = true,
    ): void {
        $report->addMessage(
            (new EventReportMessage())
                ->setAuthor($author)
                ->setRecipient($party)
                ->setDecision($decision)
                ->setContent($content)
                ->setSent($sent)
        );
    }

    private function assertOpen(EventReport $report): void
    {
        if ($report->isClosed()) {
            throw new BadRequestException('report.already_closed');
        }
    }
}
