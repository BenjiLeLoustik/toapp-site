<?php

declare(strict_types=1);

namespace App\Profile\Report;

use App\Dashboard\Task\AutomaticTasks;
use App\Entity\EstablishmentReview;
use App\Entity\MemoryComment;
use App\Entity\MemoryPost;
use App\Entity\User;
use App\Entity\UserReport;
use App\Entity\UserVote;
use App\Memory\MemoryManager;
use App\Notification\NotificationManager;
use App\Profile\Enum\UserVoteType;
use App\Profile\Report\Enum\UserReportReason;
use App\Profile\Report\Enum\UserReportStatus;
use App\Repository\EstablishmentReviewRepository;
use App\Repository\UserReportRepository;
use App\Repository\UserVoteRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\User\UserManager;
use DateTimeImmutable;

class UserReportManager
{
    private const DAILY_LIMIT = 10;

    public function __construct(
        private UserReportRepository $reports,
        private UserVoteRepository $votes,
        private UserManager $users,
        private NotificationManager $notifications,
        private AutomaticTasks $automaticTasks,
        private MemoryManager $memories,
        private EstablishmentReviewRepository $establishmentReviews,
    ) {
    }

    public function get(int $id): UserReport
    {
        return $this->reports->find($id) ?? throw new NotFoundException('report.not_found');
    }

    public function submit(User $reporter, User $profile, array $data): void
    {
        $review = $this->review($profile, (string) ($data['review'] ?? ''));
        $target = $review?->getAuthor() ?? $profile;

        if ($target->getId() === $reporter->getId()) {
            throw new BadRequestException('member_report.own');
        }

        if ($this->reports->hasOpen($reporter, $target, $review)) {
            throw new BadRequestException('member_report.already_sent');
        }

        if ($this->reports->countSince($reporter, new DateTimeImmutable('-1 day')) >= self::DAILY_LIMIT) {
            throw new BadRequestException('report.too_many');
        }

        $report = (new UserReport())
            ->setTarget($target)
            ->setReporter($reporter)
            ->setReason(UserReportReason::from((string) $data['reason']))
            ->setMessage($data['message'] ?? null);

        if ($review !== null) {
            $report->setReview($review);
        }

        $this->reports->save($report, true);
        $this->notifications->memberReportReceived($report);
        $this->automaticTasks->memberReport($report);
    }

    public function submitMemory(User $reporter, MemoryPost $post, ?MemoryComment $comment, array $data, string $url): void
    {
        $target = $comment?->getAuthor() ?? $post->getAuthor();

        if ($target === null || $target->getId() === $reporter->getId()) {
            throw new BadRequestException('memory.report_own');
        }

        $criteria = $comment !== null ? ['memoryComment' => $comment] : ['memoryPost' => $post];

        if ($this->reports->findOneBy($criteria + ['reporter' => $reporter, 'status' => UserReportStatus::Pending]) !== null) {
            throw new BadRequestException('member_report.already_sent');
        }

        if ($this->reports->countSince($reporter, new DateTimeImmutable('-1 day')) >= self::DAILY_LIMIT) {
            throw new BadRequestException('report.too_many');
        }

        $report = (new UserReport())
            ->setTarget($target)
            ->setReporter($reporter)
            ->setReason(UserReportReason::from((string) $data['reason']))
            ->setMessage($data['message'] ?? null)
            ->setMemory($post, $comment, $url);

        $this->reports->save($report, true);
        $this->notifications->memberReportReceived($report);
        $this->automaticTasks->memberReport($report);
    }

    public function submitEstablishmentReview(User $reporter, EstablishmentReview $review, array $data, string $url): void
    {
        $target = $review->getAuthor();

        if ($target === null || $target->getId() === $reporter->getId()) {
            throw new BadRequestException('member_report.own');
        }

        if ($this->reports->findOneBy(['establishmentReview' => $review, 'reporter' => $reporter, 'status' => UserReportStatus::Pending]) !== null) {
            throw new BadRequestException('member_report.already_sent');
        }

        if ($this->reports->countSince($reporter, new DateTimeImmutable('-1 day')) >= self::DAILY_LIMIT) {
            throw new BadRequestException('report.too_many');
        }

        $report = (new UserReport())
            ->setTarget($target)
            ->setReporter($reporter)
            ->setReason(UserReportReason::from((string) $data['reason']))
            ->setMessage($data['message'] ?? null)
            ->setEstablishmentReview($review, $url);

        $this->reports->save($report, true);
        $this->notifications->memberReportReceived($report);
        $this->automaticTasks->memberReport($report);
    }

    public function isBlockable(UserReport $report): bool
    {
        $target = $report->getTarget();

        return $target !== null && !$target->isDeleted() && !$target->isBlocked()
            && !$this->users->isCurrent($target) && $this->users->isManageable($target);
    }

    public function dismiss(UserReport $report, ?User $author): void
    {
        $this->assertOpen($report);
        $this->reports->save($report->close(UserReportStatus::Dismissed, $author), true);
    }

    public function handle(UserReport $report, bool $removeReview, bool $block, ?User $author, bool $removeMemory = false): void
    {
        $this->assertOpen($report);

        if ($block) {
            if (!$this->isBlockable($report)) {
                throw new BadRequestException('member_report.not_blockable');
            }

            $this->users->block($report->getTarget());
        }

        $review = $report->getReview();
        $this->reports->save($report->close(UserReportStatus::Handled, $author), true);

        if ($removeMemory) {
            if ($report->getMemoryComment() !== null) {
                $this->memories->removeComment($report->getMemoryComment());
            } elseif ($report->getMemoryPost() !== null) {
                $this->memories->removePost($report->getMemoryPost());
            }
        }

        $establishmentReview = $report->getEstablishmentReview();

        if ($removeReview && $establishmentReview !== null) {
            foreach ($this->reports->findBy(['establishmentReview' => $establishmentReview]) as $item) {
                $this->reports->save($item->clearEstablishmentReview());
            }

            $this->establishmentReviews->delete($establishmentReview, true);
        }

        if ($removeReview && $review !== null) {
            foreach ($this->reports->findBy(['review' => $review]) as $item) {
                $this->reports->save($item->clearReview());
            }

            $this->votes->delete($review, true);
        }
    }

    private function review(User $profile, string $id): ?UserVote
    {
        if ($id === '') {
            return null;
        }

        return $this->votes->findOneBy(['id' => (int) $id, 'target' => $profile, 'type' => UserVoteType::Trust])
            ?? throw new NotFoundException('profile.review_not_found');
    }

    private function assertOpen(UserReport $report): void
    {
        if ($report->isClosed()) {
            throw new BadRequestException('report.already_closed');
        }
    }
}
