<?php

declare(strict_types=1);

namespace App\Memory;

use App\Entity\Event;
use App\Entity\MemoryComment;
use App\Entity\MemoryMedia;
use App\Entity\MemoryPost;
use App\Entity\User;
use App\Memory\Enum\MemoryReaction as Reaction;
use App\Memory\Enum\MemoryTarget;
use App\Repository\MemoryCommentRepository;
use App\Repository\MemoryPostRepository;
use App\Repository\MemoryReactionRepository;

class MemoryFeed
{
    public const PAGE_SIZE = 10;

    public const VISIBLE_COMMENTS = 3;

    private const TOP_REACTIONS = 3;

    public function __construct(
        private MemoryPostRepository $posts,
        private MemoryCommentRepository $comments,
        private MemoryReactionRepository $reactions,
        private MemoryText $text,
    ) {
    }

    public function page(Event $event, User $viewer, ?int $before = null): array
    {
        $posts = $this->posts->findFeed($event, $before, self::PAGE_SIZE + 1);
        $more = count($posts) > self::PAGE_SIZE;
        $posts = array_slice($posts, 0, self::PAGE_SIZE);

        return [
            'items' => $this->items($posts, $viewer),
            'next' => $more && $posts !== [] ? end($posts)->getId() : null,
        ];
    }

    public function items(array $posts, User $viewer): array
    {
        if ($posts === []) {
            return [];
        }

        $comments = [];
        $targets = [];
        $mediaIds = [];
        $texts = [];

        foreach ($posts as $post) {
            $targets[] = MemoryTarget::Post->key($post->getId());
            $texts[] = $post->getContent();

            if (!$post->hasSingleMedia()) {
                foreach ($post->getMedia() as $media) {
                    $mediaIds[] = $media->getId();
                    $targets[] = MemoryTarget::Media->key($media->getId());
                }
            }
        }

        foreach ($this->comments->findForPosts(array_map(static fn (MemoryPost $post): ?int => $post->getId(), $posts)) as $comment) {
            $comments[$comment->getPost()->getId()][] = $comment;
            $targets[] = MemoryTarget::Comment->key($comment->getId());
            $texts[] = $comment->getContent();
        }

        $summary = $this->reactions->summarize($targets);
        $mine = $this->reactions->findTypesFor($viewer, $targets);
        $mediaComments = $this->comments->countByMedia($mediaIds);
        $this->text->prime($texts);
        $items = [];

        foreach ($posts as $post) {
            $media = [];

            foreach ($post->getMedia() as $item) {
                $media[] = [
                    'media' => $item,
                    'comments' => $mediaComments[$item->getId()] ?? 0,
                    'reactions' => $post->hasSingleMedia() ? null : $this->summary($summary, $mine, MemoryTarget::Media->key($item->getId())),
                ];
            }

            $items[] = [
                'post' => $post,
                'reactions' => $this->summary($summary, $mine, MemoryTarget::Post->key($post->getId())),
                'comments' => array_map(fn (MemoryComment $comment): array => [
                    'comment' => $comment,
                    'reactions' => $this->summary($summary, $mine, MemoryTarget::Comment->key($comment->getId())),
                ], array_slice($comments[$post->getId()] ?? [], -self::VISIBLE_COMMENTS)),
                'commentCount' => count($comments[$post->getId()] ?? []),
                'media' => $media,
            ];
        }

        return $items;
    }

    public function item(MemoryPost $post, User $viewer): array
    {
        return $this->items([$post], $viewer)[0];
    }

    public function thread(MemoryPost $post, ?MemoryMedia $media, User $viewer): array
    {
        $media = $media !== null && !$post->hasSingleMedia() ? $media : null;
        $target = $media === null ? MemoryTarget::Post->key($post->getId()) : MemoryTarget::Media->key($media->getId());
        $comments = $this->comments->findForThread($post, $media);
        $targets = [$target, ...array_map(static fn (MemoryComment $comment): string => MemoryTarget::Comment->key($comment->getId()), $comments)];
        $summary = $this->reactions->summarize($targets);
        $mine = $this->reactions->findTypesFor($viewer, $targets);
        $this->text->prime([$post->getContent(), ...array_map(static fn (MemoryComment $comment): string => $comment->getContent(), $comments)]);

        return [
            'post' => $post,
            'media' => $media,
            'reactions' => $this->summary($summary, $mine, $target),
            'comments' => array_map(fn (MemoryComment $comment): array => [
                'comment' => $comment,
                'reactions' => $this->summary($summary, $mine, MemoryTarget::Comment->key($comment->getId())),
            ], $comments),
        ];
    }

    public function comment(MemoryComment $comment, User $viewer): array
    {
        return ['comment' => $comment, 'reactions' => $this->describe(MemoryTarget::Comment->key($comment->getId()), $viewer)];
    }

    public function describe(string $target, User $viewer): array
    {
        return $this->summary($this->reactions->summarize([$target]), $this->reactions->findTypesFor($viewer, [$target]), $target);
    }

    private function summary(array $summary, array $mine, string $target): array
    {
        $counts = $summary[$target] ?? [];
        arsort($counts);

        return [
            'target' => $target,
            'total' => array_sum($counts),
            'top' => array_values(array_filter(array_map(
                static fn (string $type): ?Reaction => Reaction::tryFrom($type),
                array_slice(array_keys($counts), 0, self::TOP_REACTIONS),
            ))),
            'mine' => isset($mine[$target]) ? Reaction::tryFrom($mine[$target]) : null,
        ];
    }
}
