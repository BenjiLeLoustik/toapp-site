<?php

namespace App\Shared\Translation;

use App\Shared\Exception\TranslatableExceptionInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ExceptionTranslator
{
    private const DOMAIN = 'exception';
    private const FALLBACK_KEY = 'error.generic';

    public function __construct(
        private TranslationManagerInterface $translator,
    ) {
    }

    public function translate(?\Throwable $exception, ?string $locale = null): string
    {
        if (!$exception instanceof TranslatableExceptionInterface) {
            return $this->translator->translate(self::FALLBACK_KEY, [], self::DOMAIN, $locale);
        }

        return $this->translator->translate(
            $exception->getTranslationKey(),
            $exception->getTranslationParameters(),
            $exception->getTranslationDomain(),
            $locale,
        );
    }
}