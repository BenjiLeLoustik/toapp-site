<?php

declare(strict_types=1);

namespace App\Provider\Helper\View;

use App\Repository\ProviderCategoryRepository;
use NeoPHP\Component\View\Contract\ViewFunctionInterface;

class ProviderCategoryIconsViewHelper implements ViewFunctionInterface
{
    public function __construct(
        private ProviderCategoryRepository $categories,
    ) {
    }

    public function getName(): string
    {
        return 'provider_category_icons';
    }

    public function __invoke(): array
    {
        $icons = [];

        foreach ($this->categories->findAllForAdmin() as $category) {
            $icons[(string) $category->getId()] = $category->getIcon();
        }

        return $icons;
    }
}
