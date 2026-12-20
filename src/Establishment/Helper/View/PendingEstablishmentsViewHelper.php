<?php

declare(strict_types=1);

namespace App\Establishment\Helper\View;

use App\Repository\EstablishmentRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PendingEstablishmentsViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private EstablishmentRepository $establishments,
    ) {
    }

    public function getName(): string
    {
        return 'pending_establishments';
    }

    public function __invoke(): int
    {
        return $this->establishments->countPending();
    }
}
