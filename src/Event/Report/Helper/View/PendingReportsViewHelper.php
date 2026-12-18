<?php

declare(strict_types=1);

namespace App\Event\Report\Helper\View;

use App\Repository\EventReportRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PendingReportsViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private EventReportRepository $reports,
    ) {
    }

    public function getName(): string
    {
        return 'pending_reports';
    }

    public function __invoke(): int
    {
        return $this->reports->countPending();
    }
}
