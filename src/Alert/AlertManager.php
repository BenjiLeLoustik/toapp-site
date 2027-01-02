<?php

declare(strict_types=1);

namespace App\Alert;

use App\Alert\Enum\AlertDays;
use App\Alert\Enum\AlertFrequency;
use App\Entity\EventAlert;
use App\Entity\User;
use App\Event\Search\EventDate;
use App\Event\Search\EventPrice;
use App\Event\Search\SearchLocation;
use App\Event\Search\SearchRadius;
use App\Repository\CategoryRepository;
use App\Repository\EventAlertRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\User\UserLocation;
use App\Website\Period\Enum\Period;
use DateTimeImmutable;
use DateTimeInterface;

class AlertManager
{
    public const MAX_PER_USER = 20;

    public function __construct(
        private EventAlertRepository $alerts,
        private CategoryRepository $categories,
        private SearchRadius $radius,
        private SearchLocation $searchLocation,
        private UserLocation $location,
        private FormatContext $format,
    ) {
    }

    public function forUser(User $user): array
    {
        return $this->alerts->findByUser($user);
    }

    public function canCreate(User $user): bool
    {
        return $this->alerts->count(['user' => $user]) < self::MAX_PER_USER;
    }

    public function get(int $id, User $user): EventAlert
    {
        $alert = $this->alerts->find($id);

        return $alert instanceof EventAlert && $alert->isOwnedBy($user) ? $alert : throw new NotFoundException('alert.not_found');
    }

    public function defaults(array $query, User $user): array
    {
        $range = EventDate::tryFrom((string) ($query['date'] ?? ''))?->range($this->format->timezone());
        $locality = array_key_exists('locality', $query)
            ? $this->location->find($query['locality'])
            : $this->searchLocation->locality($user);

        return [
            'name' => '',
            'keywords' => mb_substr(trim((string) ($query['q'] ?? '')), 0, 100),
            'categories' => is_numeric($query['category'] ?? null) ? [(string) $query['category']] : [],
            'locality' => $locality === null ? null : (string) $locality->getId(),
            'radius' => (string) ($this->radius->find($query['radius'] ?? null) ?? $this->radius->preferred()),
            'days' => AlertDays::Any->value,
            'moment' => null,
            'startsOn' => $range === null ? null : $this->format->toDisplay($range[0]),
            'endsOn' => $range === null ? null : $this->format->toDisplay($range[1])->modify('-1 day'),
            'price' => EventPrice::tryFrom((string) ($query['price'] ?? ''))?->value,
            'frequency' => AlertFrequency::Instant->value,
        ];
    }

    public function data(EventAlert $alert): array
    {
        return [
            'name' => $alert->getName(),
            'keywords' => $alert->getKeywords(),
            'categories' => array_map('strval', $alert->getCategories() ?? []),
            'locality' => $alert->getLocality() === null ? null : (string) $alert->getLocality()->getId(),
            'radius' => (string) $alert->getRadius(),
            'days' => $alert->getDays()->value,
            'moment' => $alert->getMoment()?->value,
            'startsOn' => $alert->getStartsOn(),
            'endsOn' => $alert->getEndsOn(),
            'price' => $alert->getPrice()?->value,
            'frequency' => $alert->getFrequency()->value,
        ];
    }

    public function save(User $user, array $data, ?EventAlert $alert = null): void
    {
        if ($alert === null && !$this->canCreate($user)) {
            throw new BadRequestException('alert.limit', ['max' => self::MAX_PER_USER]);
        }

        $startsOn = $this->day($data['startsOn'] ?? null);
        $endsOn = $this->day($data['endsOn'] ?? null);

        if ($startsOn !== null && $endsOn !== null && $endsOn < $startsOn) {
            throw new BadRequestException('alert.dates');
        }

        $alert ??= (new EventAlert())->setUser($user);
        $categories = array_values(array_unique(array_map('intval', (array) ($data['categories'] ?? []))));

        $this->alerts->save(
            $alert
                ->setName((string) $data['name'])
                ->setKeywords(trim((string) ($data['keywords'] ?? '')) ?: null)
                ->setCategories($categories ?: null)
                ->setLocality($this->location->find($data['locality'] ?? null))
                ->setRadius($this->radius->find($data['radius'] ?? null) ?? $this->radius->preferred())
                ->setDays(AlertDays::tryFrom((string) ($data['days'] ?? '')) ?? AlertDays::Any)
                ->setMoment(Period::tryFrom((string) ($data['moment'] ?? '')))
                ->setStartsOn($startsOn)
                ->setEndsOn($endsOn)
                ->setPrice(EventPrice::tryFrom((string) ($data['price'] ?? '')))
                ->setFrequency(AlertFrequency::tryFrom((string) ($data['frequency'] ?? '')) ?? AlertFrequency::Instant)
                ->setCheckedAt(new DateTimeImmutable()),
            true,
        );
    }

    public function toggle(EventAlert $alert): void
    {
        $this->alerts->save($alert->setEnabled(!$alert->isEnabled())->setCheckedAt(new DateTimeImmutable()), true);
    }

    public function delete(EventAlert $alert): void
    {
        $this->alerts->delete($alert, true);
    }

    public function query(EventAlert $alert): array
    {
        $categories = $alert->getCategories() ?? [];

        return array_filter([
            'q' => $alert->getKeywords(),
            'radius' => $alert->getLocality() === null ? null : $alert->getRadius(),
            'category' => count($categories) === 1 ? $categories[0] : null,
            'price' => $alert->getPrice()?->value,
        ], static fn (mixed $value): bool => $value !== null && $value !== '') + ['locality' => $alert->getLocality()?->getId() ?? ''];
    }

    public function categories(): array
    {
        $categories = [];

        foreach ($this->categories->findEnabled() as $category) {
            $categories[(string) $category->getId()] = ['name' => $category->translate()->getName(), 'icon' => $category->getIcon()];
        }

        return $categories;
    }

    private function day(mixed $date): ?DateTimeImmutable
    {
        return $date instanceof DateTimeInterface ? new DateTimeImmutable($date->format('Y-m-d')) : null;
    }
}
