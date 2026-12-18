<?php

namespace App\Helper\View;

use App\Shared\Enum\TranslatableEnumInterface;
use App\Shared\Translation\EnumTranslator;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class TransEnumViewHelper implements ViewFilterInterface
{
    public function __construct(
        private EnumTranslator $translator,
    ) {
    }

    public function getName(): string
    {
        return 'trans_enum';
    }

    public function __invoke(?TranslatableEnumInterface $enum, array $parameters = [], ?string $locale = null): string
    {
        return $this->translator->translate($enum, $parameters, $locale);
    }
}