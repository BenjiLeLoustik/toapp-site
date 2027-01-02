<?php

declare(strict_types=1);

namespace App\Audience;

use App\Audience\Enum\AudienceSubject;
use App\Repository\ContentStatRepository;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Session\SessionManagerInterface;

class AudienceRecorder
{
    private const SESSION_KEY = 'audience';

    private const SESSION_LIMIT = 300;

    public function __construct(
        private ContentStatRepository $stats,
        private SessionManagerInterface $session,
        private VisitorFilter $visitors,
    ) {
    }

    public function view(AudienceSubject $subject, int $id, Request $request): void
    {
        if ($this->isNew('view', $subject, $id, $request)) {
            $this->stats->addView($subject, $id);
        }
    }

    public function share(AudienceSubject $subject, int $id, Request $request): void
    {
        if ($this->isNew('share', $subject, $id, $request)) {
            $this->stats->addShare($subject, $id);
        }
    }

    private function isNew(string $action, AudienceSubject $subject, int $id, Request $request): bool
    {
        if (!$this->visitors->isHuman($request)) {
            return false;
        }

        $seen = $this->session->get(self::SESSION_KEY);
        $seen = is_array($seen) ? $seen : [];
        $key = implode('.', [date('Ymd'), $action, $subject->value, $id]);

        if (in_array($key, $seen, true)) {
            return false;
        }

        $seen[] = $key;
        $this->session->set(self::SESSION_KEY, array_slice($seen, -self::SESSION_LIMIT));

        return true;
    }
}
