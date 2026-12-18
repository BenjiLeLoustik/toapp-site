<?php

namespace App\Helper\View;

use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\View\Contract\ViewFilterInterface;
use Throwable;

class TransExceptionViewHelper implements ViewFilterInterface
{
    public function __construct(
        private ExceptionTranslator $translator,
    ) {
    }

    public function getName(): string
    {
        return 'trans_exception';
    }

    public function __invoke(?Throwable $exception, ?string $locale = null): string
    {
        return $this->translator->translate($exception, $locale);
    }
}