<?php

namespace App\Shared\Exception;

use NeoPHP\Component\Exception\Exception\FrameworkException;

class AppException extends FrameworkException implements TranslatableExceptionInterface
{
    protected const DOMAIN = 'exception';
    protected const STATUS_CODE = 500;

    public function __construct(
        private string $translationKey,
        array $parameters = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($this->translationKey, 0, $previous, $parameters);
        $this->setStatusCode(static::STATUS_CODE);
    }


    public function getTranslationKey(): string
    {
        return $this->translationKey;
    }

    public function getTranslationParameters(): array
    {
        return $this->getContext();
    }

    public function getTranslationDomain(): string
    {
        return static::DOMAIN;
    }
}