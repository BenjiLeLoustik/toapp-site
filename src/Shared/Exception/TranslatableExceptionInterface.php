<?php

namespace App\Shared\Exception;

interface TranslatableExceptionInterface
{
    public function getTranslationKey(): string;

    public function getTranslationParameters(): array;

    public function getTranslationDomain(): string;
}