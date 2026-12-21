<?php

declare(strict_types=1);

namespace App\Provider\Helper\View;

use App\Repository\ProviderRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PendingProvidersViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private ProviderRepository $providers,
    ) {
    }

    public function getName(): string
    {
        return 'pending_providers';
    }

    public function __invoke(): int
    {
        return $this->providers->countPending();
    }
}
