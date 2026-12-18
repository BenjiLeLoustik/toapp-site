<?php

namespace App\Shared\Translation;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Exception\InvalidArgumentException;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EnumTranslator
{
    public function __construct(
        private TranslationManagerInterface $translator,
    ) {
    }

    public function translate(?TranslatableEnumInterface $enum, array $parameters = [], ?string $locale = null): string
    {
        if ($enum === null) {
            return '';
        }

        return $this->translator->translate(
            $enum->getTranslationKey(),
            $parameters,
            $enum->getTranslationDomain(),
            $locale
        );
    }

    public function choices(string $enumClass, ?string $locale = null): array
    {
        if (!enum_exists($enumClass) || !is_subclass_of($enumClass, TranslatableEnumInterface::class)) {
            throw new InvalidArgumentException('enum.not_translatable', [
                'class' => $enumClass
            ]);
        }

        $choices = [];

        foreach ($enumClass::cases() as $case) {
            $choices[$case->value] = $this->translate($case, [], $locale);
        }

        return $choices;
    }
}
