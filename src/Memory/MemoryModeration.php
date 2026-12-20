<?php

declare(strict_types=1);

namespace App\Memory;

use App\Entity\Event;
use App\Entity\MemoryPost;
use App\Profile\Report\Enum\UserReportReason;
use App\Repository\EventRepository;
use App\Repository\MemoryCommentRepository;
use App\Repository\MemoryPostRepository;
use App\Repository\UserReportRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Paginator;
use DateTimeImmutable;

class MemoryModeration
{
    public const FILTER_REPORTED = 'reported';

    public const FILTER_MEDIA = 'media';

    public const FILTERS = [self::FILTER_REPORTED, self::FILTER_MEDIA];

    public const SORT_RECENT = 'recent';

    public const SORT_OLDEST = 'oldest';

    public const SORTS = [self::SORT_RECENT, self::SORT_OLDEST];

    private const PER_PAGE = 15;

    private const CONTRIBUTORS = 5;

    public function __construct(
        private MemoryPostRepository $posts,
        private MemoryCommentRepository $comments,
        private UserReportRepository $reports,
        private EventRepository $events,
        private MemoryAccess $access,
        private MemoryManager $manager,
        private Paginator $paginator,
    ) {
    }

    public function overview(Event $event, int $page, string $filter, string $search, string $sort): array
    {
        $reports = ['posts' => [], 'comments' => [], 'threads' => [], 'pending' => []];

        foreach ($this->reports->findOpenMemory($event) as $row) {
            $thread = (int) ($row['comment'] !== null ? $row['comment_post'] : $row['post']);

            if ($row['comment'] !== null) {
                $reports['comments'][(int) $row['comment']] ??= (int) $row['id'];
            } elseif ($row['post'] !== null) {
                $reports['posts'][(int) $row['post']] ??= (int) $row['id'];
            }

            $reports['threads'][$thread] = true;
            $reports['pending'][] = [
                'id' => (int) $row['id'],
                'reason' => UserReportReason::tryFrom((string) $row['reason']),
                'content' => $row['content'],
                'comment' => $row['comment'] !== null,
                'post' => $thread,
                'createdAt' => new DateTimeImmutable((string) $row['created_at']),
            ];
        }

        $ids = match ($filter) {
            self::FILTER_REPORTED => array_keys($reports['threads']),
            self::FILTER_MEDIA => array_map('intval', $this->posts->getOrm()->getConnection()->fetchFirstColumn(
                'SELECT DISTINCT m.post_id FROM memory_media m JOIN memory_post p ON p.id = m.post_id WHERE p.event_id = ?',
                [$event->getId()],
            )),
            default => null,
        };

        $result = $this->paginator->paginate(
            $this->posts->createModerationQuery($event, $ids, $search, $sort === self::SORT_OLDEST),
            $page,
            self::PER_PAGE,
        );
        $postIds = array_map(static fn (MemoryPost $post): int => (int) $post->getId(), $result->getItems());
        $comments = [];

        foreach ($this->comments->findAllForPosts($postIds) as $comment) {
            $comments[$comment->getPost()->getId()][] = $comment;
        }

        return [
            'page' => $result,
            'comments' => $comments,
            'reactions' => $this->posts->countReactionsByPost($postIds),
            'reports' => $reports,
            'contributors' => $this->posts->findContributors($event, self::CONTRIBUTORS),
            'stats' => $this->posts->countMedia($event) + $this->posts->countActivity($event) + [
                'members' => count($this->access->memberIds($event)),
                'reported' => count($reports['posts']) + count($reports['comments']),
            ],
        ];
    }

    public function toggle(Event $event): void
    {
        $this->events->save($event->setMemoriesEnabled(!$event->hasMemories()), true);
    }

    public function removePost(Event $event, int $id): void
    {
        $this->manager->removePost($this->posts->findOneForEvent($id, $event) ?? throw new NotFoundException('memory.post_not_found'));
    }

    public function removeComment(Event $event, int $id): void
    {
        $this->manager->removeComment($this->comments->findOneForEvent($id, $event) ?? throw new NotFoundException('memory.comment_not_found'));
    }
}
