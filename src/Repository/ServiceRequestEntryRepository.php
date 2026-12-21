<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ServiceRequest;
use App\Entity\ServiceRequestEntry;
use App\Entity\User;
use App\Provider\Request\Enum\ServiceRequestParty;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class ServiceRequestEntryRepository extends AbstractRepository
{
    protected string $entityClass = ServiceRequestEntry::class;

    public function lastId(ServiceRequest $request, ?ServiceRequestParty $party = null): int
    {
        $query = $this->createQueryBuilder('n')
            ->select('MAX(n.id) AS last')
            ->where('n.request = :request')
            ->setParameter('request', $request);

        if ($party !== null) {
            $query->andWhere('n.party = :party')->setParameter('party', $party->value);
        }

        return (int) $query->getSingleScalarResult();
    }

    public function countUnread(User $user, ServiceRequestParty $party): array
    {
        $provider = $party === ServiceRequestParty::Provider;
        $rows = $this->createQueryBuilder('n')
            ->select('r.id AS request', 'COUNT(n.id) AS total')
            ->join('n.request', 'r')
            ->leftJoin('r.provider', 'p')
            ->where($provider ? 'p.owner = :user' : 'r.organizer = :user')
            ->andWhere($provider ? 'n.id > r.providerSeen' : 'n.id > r.organizerSeen')
            ->andWhere('n.party IS NULL OR n.party != :party')
            ->setParameter('user', $user)
            ->setParameter('party', $party->value)
            ->groupBy('r.id')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'request'));
    }
}
