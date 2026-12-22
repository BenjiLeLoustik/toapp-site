<?php

declare(strict_types=1);

namespace App\Wallet;

use App\Helper\MoneyHelper;
use App\Service\FormatContext;

class TikoFormatter
{
    public const CODE = 'TIKO';

    public const SYMBOL = 'Ŧ';

    public const DECIMALS = 2;

    public const VALUE = 100;

    public const VALUE_CURRENCY = 'EUR';

    public function __construct(
        private FormatContext $context,
    ) {
    }

    public function format(int $amount, bool $signed = false, bool $trim = false): string
    {
        $text = MoneyHelper::format($amount, self::CODE, self::DECIMALS, $this->context->locale(), self::SYMBOL, $trim);

        return $signed && $amount > 0 ? '+' . $text : $text;
    }

    public function toMinor(string|int|float $amount): int
    {
        return MoneyHelper::toMinor($amount, self::DECIMALS);
    }
}
