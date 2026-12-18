<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\City;
use App\Entity\Event;
use App\Entity\Locality;
use App\Event\Enum\EventAccess;
use App\Event\Enum\EventStatus;
use App\Helper\StringHelper;
use App\Repository\Trait\PeriodSlotTrait;
use App\Website\Period\PeriodSlot;
use Closure;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Contract\AbstractRepository;
use NeoPHP\Package\Orm\Query\QueryBuilder;

class CityRepository extends AbstractRepository
{
    use PeriodSlotTrait;

    protected string $entityClass = City::class;

    public function findOrCreate(Locality $locality): City
    {
        $area = $locality->getArea();
        $countryCode = $locality->getCountryCode();
        $city = $this->match($locality, fn (string $slug): ?City => $this->findOneBySlug($slug, $countryCode));

        if ($city !== null) {
            return $city->getArea() === null ? $city->setArea($area) : $city;
        }

        $slug = City::slugify($locality->getName());

        if ($this->findOneBySlug($slug, $countryCode) !== null) {
            $slug = City::slugify($locality->getName() . ' ' . $area);
        }

        $city = (new City())
            ->setName($locality->getName())
            ->setSlug($slug)
            ->setCountryCode($countryCode)
            ->setArea($area);
        $this->save($city);

        return $city;
    }

    public function matchLocalities(array $localities, string $countryCode): array
    {
        if ($localities === []) {
            return [];
        }

        $cities = [];

        foreach ($this->findBy(['countryCode' => $countryCode]) as $city) {
            $cities[$city->getSlug()] = $city;
        }

        $matches = [];

        foreach ($localities as $locality) {
            $matches[$locality->getId()] = $this->match($locality, static fn (string $slug): ?City => $cities[$slug] ?? null);
        }

        return array_filter($matches);
    }

    public function findOneBySlug(string $slug, string $countryCode): ?City
    {
        return $this->findOneBy([
            'countryCode' => $countryCode,
            'slug' => $slug,
        ]);
    }

    public function createSearchQuery(string $query, ?string $countryCode): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->orderBy('c.name')
            ->addOrderBy('c.id');

        if ($query !== '') {
            $queryBuilder
                ->andWhere('c.name LIKE :query OR c.area LIKE :query')
                ->setParameter('query', '%' . StringHelper::escapeLike($query) . '%');
        }

        if ($countryCode !== null) {
            $queryBuilder
                ->andWhere('c.countryCode = :country')
                ->setParameter('country', $countryCode);
        }

        return $queryBuilder;
    }

    public function findFeatured(): array
    {
        return $this->findBy(['featured' => true], ['position' => 'ASC', 'id' => 'ASC']);
    }

    public function findPopular(?string $countryCode, array $countryCodes, ?int $limit = null, ?PeriodSlot $slot = null): array
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->select('c.id AS id', 'COUNT(e.id) AS total')
            ->join(Event::class, 'e', 'e.city = c.id')
            ->where('e.status = :status')
            ->andWhere('e.deletedAt IS NULL')
            ->andWhere('e.access = :access')
            ->andWhere('e.endsAt >= :now')
            ->andWhere('c.countryCode IN (:countries)')
            ->setParameter('status', EventStatus::Published->value)
            ->setParameter('access', EventAccess::Public->value)
            ->setParameter('now', new DateTimeImmutable())
            ->setParameter('countries', $countryCodes)
            ->setParameter('country', (string) $countryCode)
            ->groupBy('c.id', 'c.countryCode', 'c.featured', 'c.position')
            ->orderBy('(c.countryCode = :country)', 'DESC')
            ->addOrderBy('c.featured', 'DESC')
            ->addOrderBy('c.position', 'ASC')
            ->addOrderBy('total', 'DESC')
            ->addOrderBy('c.id', 'ASC')
            ->setMaxResults($limit);

        $rows = $this->startingIn($queryBuilder, 'e.startsAt', $slot)->getScalarResult();

        $ids = array_map('intval', array_column($rows, 'id'));

        if ($ids === []) {
            return [];
        }

        $cities = $this->findBy(['id' => $ids]);
        $positions = array_flip($ids);

        usort($cities, static fn (City $a, City $b): int => $positions[$a->getId()] <=> $positions[$b->getId()]);

        return $cities;
    }

    private function match(Locality $locality, Closure $find): ?City
    {
        $city = $find(City::slugify($locality->getName()));

        if ($city === null || $city->getArea() === null || $city->getArea() === $locality->getArea()) {
            return $city;
        }

        return $find(City::slugify($locality->getName() . ' ' . $locality->getArea()));
    }
}
