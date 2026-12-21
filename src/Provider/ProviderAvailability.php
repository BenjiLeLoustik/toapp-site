<?php

declare(strict_types=1);

namespace App\Provider;

use App\Entity\Event;
use App\Entity\Provider;
use App\Helper\GeoHelper;
use App\Repository\ServiceRequestRepository;
use DateTimeImmutable;
use DateTimeInterface;

class ProviderAvailability
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        private ServiceRequestRepository $requests,
    ) {
    }

    public function distance(Provider $provider, Event $event): ?float
    {
        if (!GeoHelper::isValidCoordinates($event->getLatitude(), $event->getLongitude()) || !$provider->hasCoordinates()) {
            return null;
        }

        return GeoHelper::distance($provider->getLatitude(), $provider->getLongitude(), $event->getLatitude(), $event->getLongitude());
    }

    public function covers(Provider $provider, Event $event): bool
    {
        $distance = $this->distance($provider, $event);

        return $distance !== null && $distance <= $provider->getRadius();
    }

    public function isFree(Provider $provider, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt, ?int $except = null): bool
    {
        return $this->free([$provider], $startsAt, $endsAt, $except) !== [];
    }

    public function free(array $providers, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt, ?int $except = null): array
    {
        $ids = array_map(static fn (Provider $provider): int => $provider->getId(), array_values($providers));
        $slots = [];

        foreach ($this->requests->findBookedSlots($ids, $startsAt, $endsAt, $except) as $row) {
            $slots[(int) $row['provider']][] = [$this->date($row['starts']), $this->date($row['ends'])];
        }

        return array_values(array_filter(
            $providers,
            fn (Provider $provider): bool => $this->peak($slots[$provider->getId()] ?? [], $this->date($startsAt)) < $provider->getCapacity(),
        ));
    }

    private function peak(array $slots, string $start): int
    {
        $peak = 0;

        foreach ([$start, ...array_column($slots, 0)] as $moment) {
            $moment = max($moment, $start);
            $peak = max($peak, count(array_filter($slots, static fn (array $slot): bool => $slot[0] <= $moment && $slot[1] > $moment)));
        }

        return $peak;
    }

    private function date(mixed $value): string
    {
        return $value instanceof DateTimeInterface ? $value->format(self::DATE_FORMAT) : (string) $value;
    }
}
