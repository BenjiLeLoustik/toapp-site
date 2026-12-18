<?php

declare(strict_types=1);

namespace App\Review;

use App\Entity\User;
use App\Entity\UserVote;
use App\Repository\UserVoteRepository;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class TrustScore
{
    private array $loaded = [];

    public function __construct(
        private UserVoteRepository $votes,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function of(User $user): Trust
    {
        if (!isset($this->loaded[$user->getId()])) {
            $this->preload([$user]);
        }

        return $this->loaded[$user->getId()];
    }

    public function preload(array $users): void
    {
        $ids = array_values(array_unique(array_map(static fn (User $user): int => (int) $user->getId(), $users)));
        $rows = $this->votes->findTrust($ids);

        foreach ($ids as $id) {
            $row = $rows[$id] ?? null;
            $this->loaded[$id] = $row === null
                ? new Trust()
                : new Trust($this->score($row['average']), $row['average'], $row['reviews'], $row['authors']);
        }
    }

    public function describe(User $user): string
    {
        $trust = $this->of($user);

        return $this->translator->translate('review.trust.sentence.' . ($trust->getScore() === null ? 'unknown' : 'known'), [
            'score' => $trust->getScore() ?? 0,
            'count' => $trust->getReviews(),
            'level' => $this->translator->translate('review.trust.level.' . $trust->getLevel()->value),
        ]);
    }

    private function score(float $average): int
    {
        return (int) round(($average - UserVote::MIN_RATING) / (UserVote::MAX_RATING - UserVote::MIN_RATING) * 100);
    }
}
