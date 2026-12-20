<?php

declare(strict_types=1);

namespace App\Memory;

use App\Entity\Event;
use App\Entity\MemoryComment;
use App\Entity\MemoryMedia;
use App\Entity\MemoryPost;
use App\Entity\MemoryReaction;
use App\Entity\User;
use App\Memory\Enum\MemoryReaction as Reaction;
use App\Memory\Enum\MemoryTarget;
use App\Notification\NotificationInbox;
use App\Repository\MemoryCommentRepository;
use App\Repository\MemoryMediaRepository;
use App\Repository\MemoryPostRepository;
use App\Repository\MemoryReactionRepository;
use App\Repository\UserReportRepository;
use App\Shared\Exception\AccessDeniedException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Request\UploadedFile;
use NeoPHP\Component\Routing\RoutingManagerInterface;

class MemoryManager
{
    public const CONTENT_MAX_LENGTH = 5000;

    public const COMMENT_MAX_LENGTH = 2000;

    public function __construct(
        private MemoryAccess $access,
        private MemoryMediaStorage $storage,
        private MemoryText $text,
        private MemoryPostRepository $posts,
        private MemoryMediaRepository $media,
        private MemoryCommentRepository $comments,
        private MemoryReactionRepository $reactions,
        private UserReportRepository $reports,
        private NotificationInbox $inbox,
        private RoutingManagerInterface $routing,
    ) {
    }

    public function post(Event $event, int $id): MemoryPost
    {
        return $this->posts->findOneForEvent($id, $event) ?? throw new NotFoundException('memory.post_not_found');
    }

    public function media(Event $event, int $id): MemoryMedia
    {
        return $this->media->findOneForEvent($id, $event) ?? throw new NotFoundException('memory.post_not_found');
    }

    public function comment(Event $event, int $id): MemoryComment
    {
        return $this->comments->findOneForEvent($id, $event) ?? throw new NotFoundException('memory.comment_not_found');
    }

    public function publish(Event $event, User $author, ?string $content, array $files): MemoryPost
    {
        $files = array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile));

        if (trim((string) $content) === '' && $files === []) {
            throw new BadRequestException('memory.post_empty');
        }

        if (count($files) > MemoryMediaStorage::MAX_FILES) {
            throw new BadRequestException('memory.too_many_files', ['max' => MemoryMediaStorage::MAX_FILES]);
        }

        [$content, $mentioned] = $this->text->encode(trim((string) $content), $this->access->members($event), $author);
        $post = (new MemoryPost($event, $author))->setContent($content);
        $stored = [];

        try {
            foreach ($files as $position => $file) {
                $media = $this->storage->store($event, $file, $position);
                $stored[] = $media;
                $post->addMedia($media);
            }
        } catch (BadRequestException $exception) {
            array_walk($stored, fn (MemoryMedia $media) => $this->storage->remove($media));

            throw $exception;
        }

        $this->posts->save($post, true);

        $url = $this->url($event, 'memory-post-' . $post->getId());
        $values = ['name' => $author->getFullName(), 'event' => $event->getTitle()];
        $mentionedIds = array_map(static fn (User $user): ?int => $user->getId(), $mentioned);

        $this->inbox->recordMany($mentioned, 'memory_mention', $values, $url);
        $this->inbox->recordMany(array_filter(
            $this->access->members($event),
            static fn (User $member): bool => $member->getId() !== $author->getId() && !in_array($member->getId(), $mentionedIds, true),
        ), 'memory_post', $values, $url);

        return $post;
    }

    public function addComment(Event $event, User $author, MemoryPost $post, ?MemoryMedia $media, string $content): MemoryComment
    {
        $content = trim($content);

        if ($content === '') {
            throw new BadRequestException('memory.comment_empty');
        }

        if (mb_strlen($content) > self::COMMENT_MAX_LENGTH) {
            throw new BadRequestException('memory.comment_too_long', ['max' => self::COMMENT_MAX_LENGTH]);
        }

        $media = $media !== null && !$post->hasSingleMedia() ? $media : null;
        [$content, $mentioned] = $this->text->encode($content, $this->access->members($event), $author);
        $comment = new MemoryComment($post, $media, $author, $content);
        $this->comments->save($comment, true);

        $url = $this->url($event, 'memory-comment-' . $comment->getId(), $post, $media);
        $values = ['name' => $author->getFullName(), 'event' => $event->getTitle()];
        $postAuthor = $post->getAuthor();
        $mentioned = array_filter($mentioned, static fn (User $user): bool => $user->getId() !== $postAuthor?->getId());

        $this->inbox->recordMany($mentioned, 'memory_mention', $values, $url);

        if ($postAuthor !== null && $postAuthor->getId() !== $author->getId() && $this->access->isMember($event, $postAuthor)) {
            $this->inbox->record($postAuthor, 'memory_comment', $values, $url);
        }

        return $comment;
    }

    public function react(Event $event, User $user, string $target, string $type): array
    {
        [$kind, $id] = array_pad(explode(':', $target, 2), 2, '');
        $kind = MemoryTarget::tryFrom($kind) ?? throw new BadRequestException('memory.reaction_invalid');
        $reaction = Reaction::tryFrom($type) ?? throw new BadRequestException('memory.reaction_invalid');
        $id = (int) $id;

        [$post, $media, $comment] = match ($kind) {
            MemoryTarget::Post => [$this->post($event, $id), null, null],
            MemoryTarget::Media => [null, $this->media($event, $id), null],
            MemoryTarget::Comment => [null, null, $this->comment($event, $id)],
        };

        if ($media !== null && $media->getPost()->hasSingleMedia()) {
            [$post, $media, $kind, $id] = [$media->getPost(), null, MemoryTarget::Post, (int) $media->getPost()->getId()];
        }

        $key = $kind->key($id);
        $existing = $this->reactions->findOneFor($user, $key);

        if ($existing !== null && $existing->getType() === $reaction) {
            $this->reactions->delete($existing, true);

            return [$key, null];
        }

        if ($existing !== null) {
            $this->reactions->save($existing->setType($reaction), true);

            return [$key, $reaction];
        }

        $this->reactions->save((new MemoryReaction($user, $key, $post, $media, $comment))->setType($reaction), true);

        $owner = $comment?->getAuthor() ?? ($post ?? $media?->getPost())?->getAuthor();

        if ($owner !== null && $owner->getId() !== $user->getId() && $this->access->isMember($event, $owner)) {
            $parent = $comment?->getPost() ?? $post ?? $media->getPost();
            $anchor = $comment !== null ? 'memory-comment-' . $comment->getId() : 'memory-post-' . $parent->getId();

            $this->inbox->record(
                $owner,
                $comment !== null ? 'memory_comment_reaction' : 'memory_reaction',
                ['name' => $user->getFullName(), 'event' => $event->getTitle(), 'reaction' => $reaction->emoji()],
                $this->url($event, $anchor, $parent, $comment?->getMedia() ?? $media),
            );
        }

        return [$key, $reaction];
    }

    public function deletePost(Event $event, User $user, MemoryPost $post): void
    {
        if (!$post->isWrittenBy($user) && !$event->isOrganizedBy($user)) {
            throw new AccessDeniedException('memory.delete_forbidden');
        }

        $this->removePost($post);
    }

    public function deleteComment(Event $event, User $user, MemoryComment $comment): void
    {
        if (!$comment->isWrittenBy($user) && !$event->isOrganizedBy($user)) {
            throw new AccessDeniedException('memory.delete_forbidden');
        }

        $this->removeComment($comment);
    }

    public function removePost(MemoryPost $post): void
    {
        $media = iterator_to_array($post->getMedia());

        foreach ($this->reports->findBy(['memoryPost' => $post]) as $report) {
            $this->reports->save($report->clearMemory());
        }

        $this->posts->delete($post, true);

        foreach ($media as $item) {
            $this->storage->remove($item);
        }
    }

    public function removeComment(MemoryComment $comment): void
    {
        foreach ($this->reports->findBy(['memoryComment' => $comment]) as $report) {
            $this->reports->save($report->clearMemory());
        }

        $this->comments->delete($comment, true);
    }

    public function url(Event $event, ?string $anchor = null, ?MemoryPost $post = null, ?MemoryMedia $media = null): string
    {
        $parameters = ['slug' => $event->getSlug()];

        if ($media !== null && $post !== null && !$post->hasSingleMedia()) {
            $parameters['media'] = $media->getId();
        }

        return $this->routing->generate('memory_show', $parameters, true) . ($anchor !== null ? '#' . $anchor : '');
    }
}
