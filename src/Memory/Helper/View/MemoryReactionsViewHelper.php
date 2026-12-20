<?php

declare(strict_types=1);

namespace App\Memory\Helper\View;

use App\Memory\Enum\MemoryReaction;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class MemoryReactionsViewHelper implements ViewFunctionInterface
{
    public function getName(): string
    {
        return 'memory_reactions';
    }

    public function __invoke(): array
    {
        return MemoryReaction::cases();
    }
}
