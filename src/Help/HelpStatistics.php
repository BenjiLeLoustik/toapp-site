<?php

declare(strict_types=1);

namespace App\Help;

use App\Audience\Enum\AudienceSubject;
use App\Entity\HelpArticle;
use App\Entity\HelpSearch;
use App\Repository\ContentStatRepository;
use App\Repository\HelpArticleRepository;
use App\Repository\HelpFeedbackRepository;
use App\Repository\HelpSearchRepository;
use App\Statistics\Enum\StatisticsPeriod;
use App\Statistics\TrendBuilder;
use DateTimeImmutable;

class HelpStatistics
{
    private const SEARCH_LIMIT = 8;

    public function __construct(
        private HelpArticleRepository $articles,
        private HelpFeedbackRepository $feedback,
        private HelpSearchRepository $searches,
        private ContentStatRepository $stats,
        private TrendBuilder $trends,
    ) {
    }

    public function overview(StatisticsPeriod $period): array
    {
        $articles = $this->articles->findAllForAdmin();
        $ids = array_map(static fn (HelpArticle $article): int => (int) $article->getId(), $articles);
        $since = TrendBuilder::since($period);
        $start = $period->start(new DateTimeImmutable('today'));
        $figures = [
            'views' => ['icon' => 'eye', 'trend' => $this->trends->build($period, $this->stats->findDays([AudienceSubject::HelpArticle->value => $ids], $since)['views'])],
            'helpful' => ['icon' => 'thumbs-up', 'trend' => $this->trends->build($period, $this->feedback->countByAnswer(true, $since))],
            'unhelpful' => ['icon' => 'thumbs-down', 'trend' => $this->trends->build($period, $this->feedback->countByAnswer(false, $since))],
        ];

        return [
            'figures' => $figures,
            'rate' => self::rate($figures['helpful']['trend']->value, $figures['unhelpful']['trend']->value),
            'articles' => $this->articles($articles, $ids, $start),
            'missing' => $this->terms(false),
            'popular' => $this->terms(true),
        ];
    }

    public static function rate(int $helpful, int $unhelpful): ?int
    {
        $total = $helpful + $unhelpful;

        return $total === 0 ? null : (int) round($helpful * 100 / $total);
    }

    private function articles(array $articles, array $ids, DateTimeImmutable $start): array
    {
        $views = $this->stats->totals(AudienceSubject::HelpArticle, $ids, $start);
        $answers = $this->feedback->countByArticle($start);
        $rows = array_map(static function (HelpArticle $article) use ($views, $answers): array {
            $counts = $answers[$article->getId()] ?? ['helpful' => 0, 'unhelpful' => 0];

            return $counts + [
                'article' => $article,
                'views' => $views[$article->getId()]['views'] ?? 0,
                'rate' => self::rate($counts['helpful'], $counts['unhelpful']),
            ];
        }, $articles);

        usort($rows, static fn (array $a, array $b): int => $b['views'] <=> $a['views'] ?: $b['unhelpful'] <=> $a['unhelpful']);

        return $rows;
    }

    private function terms(bool $found): array
    {
        return array_map(
            static fn (HelpSearch $search): array => ['name' => $search->getTerm(), 'total' => $search->getSearches()],
            $this->searches->findTop($found, self::SEARCH_LIMIT),
        );
    }
}
