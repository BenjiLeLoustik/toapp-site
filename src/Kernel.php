<?php

declare(strict_types=1);

namespace App;

use App\Shared\Translation\DatabaseLocaleProvider;
use App\Shared\Translation\TranslationRuntimeProvider;
use NeoPHP\Component\Kernel\Contract\AbstractKernel;

class Kernel extends AbstractKernel
{
    protected function providers(): iterable
    {
        yield DatabaseLocaleProvider::class;
        yield TranslationRuntimeProvider::class;
    }
}