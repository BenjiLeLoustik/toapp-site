<?php

declare(strict_types=1);

namespace App\Memory;

use App\Entity\User;
use App\Repository\UserRepository;
use NeoPHP\Component\Routing\RoutingManagerInterface;

class MemoryText
{
    private const TOKEN = '/@\[([a-f0-9]{8,32})\]/';

    private array $users = [];

    public function __construct(
        private UserRepository $repository,
        private RoutingManagerInterface $routing,
    ) {
    }

    public function encode(string $text, array $members, ?User $author = null): array
    {
        $mentioned = [];

        usort($members, static fn (User $a, User $b): int => mb_strlen($b->getFullName()) <=> mb_strlen($a->getFullName()));

        foreach ($members as $member) {
            $name = $member->getFullName();

            if ($name === '' || !str_contains($text, '@' . $name)) {
                continue;
            }

            $text = (string) preg_replace('/@' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/u', '@[' . $member->getPublicId() . ']', $text, -1, $count);

            if ($count > 0 && $member->getId() !== $author?->getId()) {
                $mentioned[$member->getId()] = $member;
            }
        }

        return [$text, array_values($mentioned)];
    }

    public function prime(array $texts): void
    {
        $ids = [];

        foreach ($texts as $text) {
            if (is_string($text) && preg_match_all(self::TOKEN, $text, $matches)) {
                array_push($ids, ...$matches[1]);
            }
        }

        $ids = array_values(array_diff(array_unique($ids), array_keys($this->users)));

        if ($ids === []) {
            return;
        }

        foreach ($ids as $id) {
            $this->users[$id] = null;
        }

        foreach ($this->repository->findBy(['publicId' => $ids]) as $user) {
            $this->users[$user->getPublicId()] = $user;
        }
    }

    public function plain(?string $text): string
    {
        $this->prime([$text]);

        return (string) preg_replace_callback(self::TOKEN, function (array $match): string {
            $user = $this->users[$match[1]] ?? null;

            return '@' . ($user !== null && !$user->isDeleted() ? $user->getFullName() : '');
        }, (string) $text);
    }

    public function render(?string $text): string
    {
        $this->prime([$text]);

        $html = htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = (string) preg_replace_callback(self::TOKEN, function (array $match): string {
            $user = $this->users[$match[1]] ?? null;

            if ($user === null || $user->isDeleted()) {
                return '<span class="memory-mention memory-mention--gone">@</span>';
            }

            return sprintf(
                '<a class="memory-mention" href="%s">@%s</a>',
                htmlspecialchars($this->routing->generate('profile_show', ['publicId' => $user->getPublicId()]), ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($user->getFullName(), ENT_QUOTES, 'UTF-8'),
            );
        }, $html);

        return nl2br($html, false);
    }
}
