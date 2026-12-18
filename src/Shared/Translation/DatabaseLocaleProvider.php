<?php

declare(strict_types=1);

namespace App\Shared\Translation;

use NeoPHP\Component\Config\ConfigManagerInterface;
use NeoPHP\Component\Container\ContainerManagerInterface;
use NeoPHP\Component\Database\DatabaseManagerInterface;
use NeoPHP\Package\Translation\Provider\TranslationProvider;
use NeoPHP\Package\Translation\Trace\TranslationTrace;
use NeoPHP\Package\Translation\TranslationManager;
use NeoPHP\Package\Translation\TranslationManagerInterface;
use NeoPHP\Package\Yaml\YamlManagerInterface;
use Throwable;

class DatabaseLocaleProvider extends TranslationProvider
{
    private const LOCALES_QUERY = 'SELECT `code` FROM `website_locale` WHERE `enabled` = 1 ORDER BY `position`, `code`';

    public function register(ContainerManagerInterface $container): void
    {
        $container->singleton(TranslationManagerInterface::class, static function (ContainerManagerInterface $container): TranslationManagerInterface {
            $config = $container->has(ConfigManagerInterface::class) ? (array) ($container->get(ConfigManagerInterface::class)->get(self::CONFIG_KEY, []) ?? []) : [];
            $locales = self::databaseLocales($container);

            if ($locales !== []) {
                $config['locales'] = $locales;
            }

            $translator = new TranslationManager(
                $config,
                $container->has('kernel.root_path') ? (string) $container->get('kernel.root_path') : null,
                $container->has('kernel.cache_path') ? (string) $container->get('kernel.cache_path') : null,
                $container->has('kernel.debug') && (bool) $container->get('kernel.debug'),
                $container->has(YamlManagerInterface::class) ? $container->get(YamlManagerInterface::class) : null,
            );

            self::addPackageResources($translator, $container);

            return self::profilingEnabled($container) ? $translator->setTrace(new TranslationTrace()) : $translator;
        });
    }

    public function boot(ContainerManagerInterface $container): void
    {
    }

    private static function databaseLocales(ContainerManagerInterface $container): array
    {
        if (!$container->has(DatabaseManagerInterface::class)) {
            return [];
        }

        try {
            $codes = $container->get(DatabaseManagerInterface::class)->connection()->fetchFirstColumn(self::LOCALES_QUERY);
        } catch (Throwable) {
            return [];
        }

        return array_values(array_filter(array_map('strval', $codes), static fn (string $code): bool => $code !== ''));
    }
}