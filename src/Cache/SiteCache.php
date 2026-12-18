<?php

declare(strict_types=1);

namespace App\Cache;

use NeoPHP\Component\Cache\CacheManagerInterface;
use NeoPHP\Component\Event\Attribute\AsListener;
use NeoPHP\Component\Kernel\Event\RequestEvent;

class SiteCache
{
    public const TTL = 1800;
    public const KEY_PREFIX = 'site.';

    public const TAG_WEBSITE = 'site_website';
    public const TAG_EVENTS = 'site_events';
    public const TAG_CATEGORIES = 'site_categories';
    public const TAG_CITIES = 'site_cities';
    public const TAG_ARTICLES = 'site_articles';
    public const TAGS = [self::TAG_WEBSITE, self::TAG_EVENTS, self::TAG_CATEGORIES, self::TAG_CITIES, self::TAG_ARTICLES];

    private const EXCLUDED_PATHS = ['/admin', '/_'];
    private const READ_METHODS = ['GET', 'HEAD'];

    private bool $enabled = false;

    public function __construct(private CacheManagerInterface $caches)
    {
    }

    #[AsListener]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPath();
        $this->enabled = in_array($request->getMethod(), self::READ_METHODS, true);

        foreach (self::EXCLUDED_PATHS as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $this->enabled = false;
            }
        }
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function remember(string $key, callable $loader, array $tags, int $ttl = self::TTL): mixed
    {
        if (!$this->enabled) {
            return $loader();
        }

        return $this->caches->pool()->get(self::KEY_PREFIX . $key, static fn (): mixed => $loader(), $ttl, $tags);
    }

    public function invalidate(array $tags): void
    {
        if ($tags !== []) {
            $this->caches->pool()->invalidateTags(array_values(array_unique($tags)));
        }
    }

    public function clear(): void
    {
        $this->invalidate(self::TAGS);
    }
}
