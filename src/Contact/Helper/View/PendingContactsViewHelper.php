<?php

declare(strict_types=1);

namespace App\Contact\Helper\View;

use App\Repository\ContactMessageRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class PendingContactsViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private ContactMessageRepository $messages,
    ) {
    }

    public function getName(): string
    {
        return 'pending_contacts';
    }

    public function __invoke(): int
    {
        return $this->messages->countPending();
    }
}
