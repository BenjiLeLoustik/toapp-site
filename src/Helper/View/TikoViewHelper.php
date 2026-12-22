<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Wallet\TikoFormatter;
use NeoPHP\Component\View\Contract\ViewFilterInterface;

class TikoViewHelper implements ViewFilterInterface
{
    public function __construct(
        private TikoFormatter $formatter,
    ) {
    }

    public function getName(): string
    {
        return 'tiko';
    }

    public function __invoke(?int $amount, bool $signed = false, bool $trim = false): string
    {
        return $amount === null ? '' : $this->formatter->format($amount, $signed, $trim);
    }
}
