<?php

namespace App\Shared\Enum;

interface TranslatableEnumInterface
{
    public function getTranslationKey(): string;

    public function getTranslationDomain(): string;
}