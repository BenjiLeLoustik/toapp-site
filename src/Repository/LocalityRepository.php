<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Locality;
use App\Helper\StringHelper;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class LocalityRepository extends AbstractRepository
{
    private const MIN_LENGTH = 2;

    private const GROUP_KEY = "CONCAT_WS('|', l.search, COALESCE(l.department, ''), COALESCE(l.region, ''))";

    protected string $entityClass = Locality::class;

    public function countByCountry(): array
    {
        $rows = $this->createQueryBuilder('l')
            ->select('l.countryCode AS code', sprintf('COUNT(DISTINCT %s) AS total', self::GROUP_KEY))
            ->groupBy('l.countryCode')
            ->getScalarResult();

        return array_map('intval', array_column($rows, 'total', 'code'));
    }

    public function countGroups(string $countryCode, string $query = '', array $only = [], array $except = []): int
    {
        return (int) $this->groupQuery($countryCode, $query, $only, $except)
            ->select(sprintf('COUNT(DISTINCT %s)', self::GROUP_KEY))
            ->getSingleScalarResult();
    }

    public function findGroups(
        string $countryCode,
        string $query,
        array $only,
        array $except,
        int $limit,
        int $offset,
    ): array {
        $queryBuilder = $this->groupQuery($countryCode, $query, $only, $except)
            ->select('MIN(l.id) AS id', 'MIN(l.postalCode) AS code', 'COUNT(l.id) AS total')
            ->groupBy('l.search', 'l.department', 'l.region')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($query !== '') {
            $queryBuilder
                ->orderBy('(l.search LIKE :priority)', 'DESC')
                ->setParameter('priority', Locality::normalize($query) . '%');
        }

        $rows = $queryBuilder
            ->addOrderBy('l.search', 'ASC')
            ->addOrderBy('l.department', 'ASC')
            ->addOrderBy('l.region', 'ASC')
            ->getScalarResult();

        if ($rows === []) {
            return [];
        }

        $localities = [];

        foreach ($this->findBy(['id' => array_column($rows, 'id')]) as $locality) {
            $localities[$locality->getId()] = $locality;
        }

        return array_map(static fn (array $row): array => [
            'locality' => $localities[(int) $row['id']],
            'postalCode' => $row['code'],
            'total' => (int) $row['total'],
        ], $rows);
    }

    public function findNearest(string $countryCode, string $name, ?string $area, ?string $postalCode): ?Locality
    {
        $queryBuilder = $this->createQueryBuilder('l')
            ->where('l.countryCode = :country')
            ->andWhere('l.search = :search')
            ->setParameter('country', $countryCode)
            ->setParameter('search', Locality::normalize($name))
            ->setParameter('postalCode', (string) $postalCode)
            ->orderBy('(l.postalCode = :postalCode)', 'DESC')
            ->addOrderBy('l.id', 'ASC')
            ->setMaxResults(1);

        if ($area !== null) {
            $queryBuilder
                ->andWhere('l.department = :department OR l.region = :region')
                ->setParameter('department', $area)
                ->setParameter('region', $area);
        }

        return $queryBuilder->getOneOrNullResult();
    }

    public function search(string $query, array $countryCodes, ?string $countryCode, int $limit): array
    {
        $search = (string) preg_replace('/^[a-z]{1,2}-(?=\d)/', '', Locality::normalize($query));

        if (strlen($search) < self::MIN_LENGTH || $countryCodes === []) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder('l')
            ->select('MIN(l.id) AS id', 'COUNT(l.id) AS total')
            ->where('l.countryCode IN (:countries)')
            ->setParameter('countries', $countryCodes)
            ->setParameter('country', (string) $countryCode)
            ->groupBy('l.countryCode', 'l.search', 'l.region', 'l.department')
            ->orderBy('(l.countryCode = :country)', 'DESC')
            ->setMaxResults($limit);

        if (ctype_digit($search[0])) {
            $queryBuilder
                ->andWhere('l.postalCode LIKE :postalCode')
                ->setParameter('postalCode', $search . '%')
                ->addGroupBy('l.postalCode')
                ->addOrderBy('l.postalCode', 'ASC')
                ->addOrderBy('l.search', 'ASC');
        } else {
            $queryBuilder
                ->andWhere('l.search LIKE :start OR l.search LIKE :word')
                ->setParameter('start', $search . '%')
                ->setParameter('word', '%-' . $search . '%')
                ->setParameter('priority', $search . '%')
                ->addOrderBy('(l.search LIKE :priority)', 'DESC')
                ->addOrderBy('CHAR_LENGTH(l.search)', 'ASC')
                ->addOrderBy('l.search', 'ASC')
                ->addOrderBy('l.department', 'ASC');
        }

        $totals = array_column($queryBuilder->getScalarResult(), 'total', 'id');

        if ($totals === []) {
            return [];
        }

        $localities = [];

        foreach ($this->findBy(['id' => array_keys($totals)]) as $locality) {
            $localities[$locality->getId()] = $locality;
        }

        $results = [];

        foreach ($totals as $id => $total) {
            $results[] = [
                'locality' => $localities[$id],
                'postalCode' => (int) $total === 1 ? $localities[$id]->getPostalCode() : null,
            ];
        }

        return $results;
    }

    private function groupQuery(string $countryCode, string $query, array $only, array $except): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('l')
            ->where('l.countryCode = :country')
            ->setParameter('country', $countryCode);

        if ($only !== []) {
            $queryBuilder->andWhere('l.id IN (:only)')->setParameter('only', $only);
        }

        if ($except !== []) {
            $queryBuilder->andWhere('l.id NOT IN (:except)')->setParameter('except', $except);
        }

        if ($query === '') {
            return $queryBuilder;
        }

        if (ctype_digit($query[0])) {
            return $queryBuilder
                ->andWhere('l.postalCode LIKE :code')
                ->setParameter('code', StringHelper::escapeLike($query) . '%');
        }

        $search = Locality::normalize($query);

        return $queryBuilder
            ->andWhere('l.search LIKE :start OR l.search LIKE :word OR l.department LIKE :area OR l.region LIKE :area')
            ->setParameter('start', $search === '' ? '' : $search . '%')
            ->setParameter('word', $search === '' ? '' : '%-' . $search . '%')
            ->setParameter('area', StringHelper::escapeLike($query) . '%');
    }
}
