<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Website\CurrencyConverter;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class CurrencyConversionViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private CurrencyConverter $converter,
    ) {
    }

    public function getName(): string
    {
        return 'currency_conversion';
    }

    public function __invoke(string $currency): string
    {
        $conversion = $this->converter->conversion($currency);

        return $conversion === null ? '' : (string) json_encode($conversion, JSON_THROW_ON_ERROR);
    }
}
