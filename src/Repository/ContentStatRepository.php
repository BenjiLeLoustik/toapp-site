<?php

declare(strict_types=1);

namespace App\Repository;

use App\Audience\Enum\AudienceSubject;
use App\Entity\ContentStat;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ContentStatRepository extends AbstractRepository
{
    protected string $entityClass = ContentStat::class;

    public function addView(AudienceSubject $subject, int $id): void
    {
        $this->increment($subject, $id, 1, 0);
    }

    public function addShare(AudienceSubject $subject, int $id): void
    {
        $this->increment($subject, $id, 0, 1);
    }

    public function findDays(array $subjects, DateTimeImmutable $since): array
    {
        $days = ['views' => [], 'shares' => []];

        foreach ($subjects as $subject => $ids) {
            if ($ids === []) {
                continue;
            }

            $rows = $this->createQueryBuilder('s')
                ->select('s.day AS day', 'SUM(s.views) AS views', 'SUM(s.shares) AS shares')
                ->where('s.subject = :subject')
                ->andWhere('s.subjectId IN (:ids)')
                ->andWhere('s.day >= :since')
                ->setParameter('subject', $subject)
                ->setParameter('ids', $ids)
                ->setParameter('since', $since->format('Y-m-d'))
                ->groupBy('s.day')
                ->getScalarResult();

            foreach ($rows as $row) {
                $day = substr((string) $row['day'], 0, 10);
                $days['views'][$day] = ($days['views'][$day] ?? 0) + (int) $row['views'];
                $days['shares'][$day] = ($days['shares'][$day] ?? 0) + (int) $row['shares'];
            }
        }

        return $days;
    }

    public function totals(AudienceSubject $subject, array $ids, ?DateTimeImmutable $since = null): array
    {
        if ($ids === []) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder('s')
            ->select('s.subjectId AS id', 'SUM(s.views) AS views', 'SUM(s.shares) AS shares')
            ->where('s.subject = :subject')
            ->andWhere('s.subjectId IN (:ids)')
            ->setParameter('subject', $subject->value)
            ->setParameter('ids', $ids)
            ->groupBy('s.subjectId');

        if ($since !== null) {
            $queryBuilder->andWhere('s.day >= :since')->setParameter('since', $since->format('Y-m-d'));
        }

        $totals = [];

        foreach ($queryBuilder->getScalarResult() as $row) {
            $totals[(int) $row['id']] = ['views' => (int) $row['views'], 'shares' => (int) $row['shares']];
        }

        return $totals;
    }

    public function forget(AudienceSubject $subject, int $id): void
    {
        $this->getOrm()->getConnection()->executeStatement(
            'DELETE FROM content_stat WHERE subject = ? AND subject_id = ?',
            [$subject->value, $id],
        );
    }

    private function increment(AudienceSubject $subject, int $id, int $views, int $shares): void
    {
        $this->getOrm()->getConnection()->executeStatement(
            'INSERT INTO content_stat (subject, subject_id, `day`, views, shares) VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE views = views + VALUES(views), shares = shares + VALUES(shares)',
            [$subject->value, $id, date('Y-m-d'), $views, $shares],
        );
    }
}
