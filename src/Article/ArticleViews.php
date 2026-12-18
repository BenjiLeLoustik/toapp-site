<?php

declare(strict_types=1);

namespace App\Article;

use App\Access\Enum\AdminPermission;
use App\Entity\Article;
use App\Repository\ArticleRepository;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class ArticleViews
{
    private const SESSION_KEY = 'article_views';
    private const SESSION_LIMIT = 200;
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|fetch|monitor|curl|wget|python|httpclient|headless|lighthouse/i';

    public function __construct(
        private ArticleRepository $articles,
        private SessionManagerInterface $session,
        private SecurityManagerInterface $security,
    ) {
    }

    public function record(Article $article, Request $request): void
    {
        if (!$article->isPublished() || $this->isIgnored($request)) {
            return;
        }

        $seen = $this->session->get(self::SESSION_KEY);
        $seen = is_array($seen) ? $seen : [];

        if (in_array($article->getId(), $seen, true)) {
            return;
        }

        $this->articles->incrementViews($article);
        $seen[] = $article->getId();
        $this->session->set(self::SESSION_KEY, array_slice($seen, -self::SESSION_LIMIT));
    }

    private function isIgnored(Request $request): bool
    {
        $agent = (string) $request->headers->get('User-Agent', '');

        if ($agent === '' || preg_match(self::BOT_PATTERN, $agent) === 1) {
            return true;
        }

        if (strtolower((string) $request->headers->get('Purpose', $request->headers->get('Sec-Purpose', ''))) === 'prefetch') {
            return true;
        }

        return $this->security->isGranted(AdminPermission::Articles->value);
    }
}
