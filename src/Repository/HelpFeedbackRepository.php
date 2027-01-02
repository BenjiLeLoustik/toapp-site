<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HelpArticle;
use App\Entity\HelpFeedback;
use App\Helper\StringHelper;
use App\Repository\Trait\DailyCountTrait;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class HelpFeedbackRepository extends AbstractRepository
{
    use DailyCountTrait;

    protected string $entityClass = HelpFeedback::class;

    public function countByArticle(?DateTimeImmutable $since = null): array
    {
        $queryBuilder = $this->createQueryBuilder('f')
            ->select('f.article AS article', 'SUM(f.helpful) AS helpful', 'COUNT(f.id) AS total')
            ->groupBy('f.article');

        if ($since !== null) {
            $queryBuilder->where('f.createdAt >= :since')->setParameter('since', $since);
        }

        $counts = [];

        foreach ($queryBuilder->getScalarResult() as $row) {
            $counts[(int) $row['article']] = [
                'helpful' => (int) $row['helpful'],
                'unhelpful' => (int) $row['total'] - (int) $row['helpful'],
            ];
        }

        return $counts;
    }

    public function countByAnswer(bool $helpful, DateTimeImmutable $since): array
    {
        return $this->countByDay(
            $this->createQueryBuilder('f')->where('f.helpful = :helpful')->setParameter('helpful', $helpful),
            'f.createdAt',
            'f.id',
            $since,
        );
    }

    public function createCommentQuery(string $query, ?bool $helpful, ?HelpArticle $article = null): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('f')
            ->innerJoin('f.article', 'a')
            ->addSelect('a')
            ->leftJoin('f.user', 'u')
            ->addSelect('u')
            ->where('f.comment IS NOT NULL')
            ->orderBy('f.createdAt', 'DESC')
            ->addOrderBy('f.id', 'DESC');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('f.comment LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($helpful !== null) {
            $queryBuilder->andWhere('f.helpful = :helpful')->setParameter('helpful', $helpful);
        }

        if ($article !== null) {
            $queryBuilder->andWhere('f.article = :article')->setParameter('article', $article);
        }

        return $queryBuilder;
    }
}
