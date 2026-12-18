<?php

declare(strict_types=1);

namespace App\Helper\View;

use App\Entity\User;
use App\Review\Trust;
use App\Review\TrustScore;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class TrustViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private TrustScore $scores,
    ) {
    }

    public function getName(): string
    {
        return 'trust';
    }

    public function __invoke(User $user): Trust
    {
        return $this->scores->of($user);
    }
}
