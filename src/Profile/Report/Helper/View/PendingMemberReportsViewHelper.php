<?php

declare(strict_types=1);

namespace App\Profile\Report\Helper\View;

use App\Repository\UserReportRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PendingMemberReportsViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private UserReportRepository $reports,
    ) {
    }

    public function getName(): string
    {
        return 'pending_member_reports';
    }

    public function __invoke(): int
    {
        return $this->reports->countPending();
    }
}
