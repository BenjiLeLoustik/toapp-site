<?php

namespace App\Shared\Translation;

use Closure;
use NeoPHP\Component\Container\ContainerManagerInterface;
use NeoPHP\Component\Container\Contract\AbstractProvider;
use NeoPHP\Package\Translation\TranslationManager;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class TranslationRuntimeProvider extends AbstractProvider
{
    public function register(ContainerManagerInterface $container): void
    {
    }

    public function boot(ContainerManagerInterface $container): void
    {
        if (!$container->has(TranslationManagerInterface::class)) {
            return;
        }

        $translator = $container->get(TranslationManagerInterface::class);

        if ($translator instanceof TranslationManager) {
            Closure::bind(static function (TranslationManager $translator): void {
                $translator->formatter = new CompactMessageFormatter();
            }, null, TranslationManager::class)($translator);
        }

        $container->get(TranslationStorage::class)->loadRuntimeResources();
    }
}