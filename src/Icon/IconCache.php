<?php

declare(strict_types=1);

namespace App\Icon;

use NeoPHP\Component\Cache\CacheManagerInterface;
use Throwable;

class IconCache
{
    private const KEY_PREFIX = 'icons.';

    private const TTL = 604800;

    private array $icons = [];

    public function __construct(
        private CacheManagerInterface $caches,
    ) {
    }

    public function load(string $pack): array
    {
        try {
            $this->icons[$pack] ??= (array) ($this->caches->pool()->get(self::KEY_PREFIX . $pack) ?? []);
        } catch (Throwable) {
            $this->icons[$pack] = [];
        }

        return $this->icons[$pack];
    }

    public function add(string $pack, string $name, string $svg): void
    {
        $this->load($pack);
        $this->icons[$pack][$name] = $svg;
        $this->caches->pool()->set(self::KEY_PREFIX . $pack, $this->icons[$pack], self::TTL);
    }

    public function clear(string $pack): void
    {
        unset($this->icons[$pack]);
        $this->caches->pool()->delete(self::KEY_PREFIX . $pack);
    }
}
