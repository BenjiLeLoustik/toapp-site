<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Establishment;
use App\Entity\Event;
use App\Entity\Provider;
use App\Entity\PublicQuestion;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class PublicQuestionRepository extends AbstractRepository
{
    protected string $entityClass = PublicQuestion::class;

    public function findFor(Event|Establishment|Provider $subject): array
    {
        $field = match (true) {
            $subject instanceof Event => 'event',
            $subject instanceof Establishment => 'establishment',
            $subject instanceof Provider => 'provider',
        };
        $queryBuilder = $this->createQueryBuilder('q')
            ->where('q.' . $field . ' = :subject')
            ->setParameter('subject', $subject)
            ->orderBy('q.position')
            ->addOrderBy('q.id');

        if ($subject instanceof Event && $subject->getSeries() !== null) {
            $queryBuilder->where('(q.event = :subject OR q.series = :series)')->setParameter('series', $subject->getSeries());
        }

        return $queryBuilder->getResult();
    }

    public function shareWithSeries(Event $event): void
    {
        $this->getOrm()->getConnection()->executeStatement(
            'UPDATE public_question SET series_id = ?, event_id = NULL WHERE event_id = ?',
            [$event->getSeries()?->getId(), $event->getId()],
        );
    }
}
