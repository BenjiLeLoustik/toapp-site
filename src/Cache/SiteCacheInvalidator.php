<?php

declare(strict_types=1);

namespace App\Cache;

use NeoPHP\Component\Event\Attribute\AsListener;
use NeoPHP\Package\Orm\Event\LifecycleEvent;
use NeoPHP\Package\Orm\Event\PostFlushEvent;
use NeoPHP\Package\Orm\Event\PostPersistEvent;
use NeoPHP\Package\Orm\Event\PostRemoveEvent;
use NeoPHP\Package\Orm\Event\PostUpdateEvent;

class SiteCacheInvalidator
{
    private const PREFIXES = [
        'Website' => [SiteCache::TAG_WEBSITE],
        'ContactSettings' => [SiteCache::TAG_WEBSITE],
        'Event' => [SiteCache::TAG_EVENTS],
        'Category' => [SiteCache::TAG_CATEGORIES, SiteCache::TAG_EVENTS],
        'City' => [SiteCache::TAG_CITIES, SiteCache::TAG_EVENTS],
        'Article' => [SiteCache::TAG_ARTICLES],
    ];

    private const IGNORED = [
        'EventFavorite',
        'EventInvitation',
        'EventReport',
        'EventReportMessage',
        'EventReservation',
        'EventReservationOption',
        'EventReservationParticipant',
        'EventWaitlist',
    ];

    private array $pending = [];

    public function __construct(private SiteCache $cache)
    {
    }

    #[AsListener]
    public function onPersist(PostPersistEvent $event): void
    {
        $this->collect($event);
    }

    #[AsListener]
    public function onUpdate(PostUpdateEvent $event): void
    {
        $this->collect($event);
    }

    #[AsListener]
    public function onRemove(PostRemoveEvent $event): void
    {
        $this->collect($event);
    }

    #[AsListener]
    public function onFlush(PostFlushEvent $event): void
    {
        if ($this->pending === []) {
            return;
        }

        $tags = array_keys($this->pending);
        $this->pending = [];
        $this->cache->invalidate($tags);
    }

    private function collect(LifecycleEvent $event): void
    {
        $class = $event->getEntity()::class;
        $name = substr($class, (int) strrpos($class, '\\') + 1);

        if (in_array($name, self::IGNORED, true)) {
            return;
        }

        foreach (self::PREFIXES as $prefix => $tags) {
            if (str_starts_with($name, $prefix)) {
                foreach ($tags as $tag) {
                    $this->pending[$tag] = true;
                }
            }
        }
    }
}
