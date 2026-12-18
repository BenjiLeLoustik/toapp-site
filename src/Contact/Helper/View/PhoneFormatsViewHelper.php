<?php

declare(strict_types=1);

namespace App\Contact\Helper\View;

use App\Contact\PhoneFormat;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PhoneFormatsViewHelper implements ViewFunctionInterface
{
    public function getName(): string
    {
        return 'phone_formats';
    }

    public function __invoke(): array
    {
        return PhoneFormat::countries();
    }
}
