<?php

declare(strict_types=1);

namespace App\Access\Helper\View;

use App\Access\Enum\AdminPermission;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;

class AdminMenuViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private SecurityManagerInterface $security,
    ) {
    }

    public function getName(): string
    {
        return 'admin_menu';
    }

    public function __invoke(): array
    {
        $groups = [];

        foreach (AdminPermission::cases() as $permission) {
            if ($this->security->isGranted($permission->value)) {
                $groups[$permission->group()][] = $permission;
            }
        }

        return $groups;
    }
}
