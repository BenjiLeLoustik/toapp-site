<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Wallet\TikoConverter;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class ToTikoViewHelper implements ViewFilterInterface
{
    public function __construct(
        private TikoConverter $converter,
    ) {
    }

    public function getName(): string
    {
        return 'to_tiko';
    }

    public function __invoke(int $amount, string $currency): ?int
    {
        return $this->converter->convert($amount, $currency);
    }
}
