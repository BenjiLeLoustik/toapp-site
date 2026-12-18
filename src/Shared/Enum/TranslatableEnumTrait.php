<?php

namespace App\Shared\Enum;

trait TranslatableEnumTrait
{
    public function getTranslationKey(): string
    {
        $class = static::class;
        $name = substr($class, (int) strrpos($class, '\\') + 1);
        $prefix = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));

        return sprintf('%s.%s', $prefix, $this->value);
    }

    public function getTranslationDomain(): string
    {
        return 'enum';
    }
}