<?php

declare(strict_types=1);

namespace App\Error;

use NeoPHP\Component\Event\Attribute\AsListener;
use NeoPHP\Component\Kernel\Event\ExceptionEvent;

class ErrorListener
{
    public function __construct(
        private ErrorPage $page,
    ) {
    }

    #[AsListener(priority: 6)]
    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($event->getKernel()->isDebug() && $this->page->status($exception) >= 500) {
            return;
        }

        $event->setResponse($this->page->respond($exception, $event->getRequest()));
    }
}
