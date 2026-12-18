<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Website\Consent\CookieConsent;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class CookieConsentViewHelper implements ViewFunctionInterface
{
    public function __construct(private CookieConsent $consent)
    {
    }

    public function getName(): string
    {
        return 'cookie_consent';
    }

    public function __invoke(): CookieConsent
    {
        return $this->consent;
    }
}
