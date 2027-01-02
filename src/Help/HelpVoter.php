<?php

declare(strict_types=1);

namespace App\Help;

use App\Entity\HelpArticle;
use App\Entity\HelpFeedback;
use App\Entity\User;
use App\Repository\HelpFeedbackRepository;
use NeoPHP\Component\Session\SessionManagerInterface;

class HelpVoter
{
    public const COMMENT_LENGTH = 500;

    private const SESSION_KEY = 'help_votes';

    private const SESSION_LIMIT = 100;

    public function __construct(
        private HelpFeedbackRepository $feedback,
        private SessionManagerInterface $session,
    ) {
    }

    public function find(HelpArticle $article, ?User $user): ?HelpFeedback
    {
        $id = $this->votes()[$article->getId()] ?? null;
        $vote = $id === null ? null : $this->feedback->findOneBy(['id' => (int) $id, 'article' => $article]);

        return $vote ?? ($user === null ? null : $this->feedback->findOneBy(['article' => $article, 'user' => $user]));
    }

    public function vote(HelpArticle $article, ?User $user, bool $helpful): void
    {
        $vote = $this->find($article, $user) ?? (new HelpFeedback())->setArticle($article)->setUser($user);
        $this->feedback->save($vote->setHelpful($helpful), true);

        $votes = $this->votes();
        $votes[$article->getId()] = $vote->getId();
        $this->session->set(self::SESSION_KEY, array_slice($votes, -self::SESSION_LIMIT, null, true));
    }

    public function comment(HelpArticle $article, ?User $user, string $comment): bool
    {
        $vote = $this->find($article, $user);
        $comment = mb_substr(trim($comment), 0, self::COMMENT_LENGTH);

        if ($vote === null || $comment === '') {
            return false;
        }

        $this->feedback->save($vote->setComment($comment), true);

        return true;
    }

    private function votes(): array
    {
        $votes = $this->session->get(self::SESSION_KEY);

        return is_array($votes) ? $votes : [];
    }
}
