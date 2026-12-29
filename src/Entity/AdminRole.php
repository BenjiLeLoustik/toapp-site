<?php

declare(strict_types=1);

namespace App\Entity;

use App\Access\Enum\AdminPermission;
use App\Dashboard\Enum\DashboardWidget;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Icon\Enum\Icon;
use App\Repository\AdminRoleRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: AdminRoleRepository::class)]
class AdminRole implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use TranslatableTrait;

    public const DEFAULT_ICON = Icon::Shield->value;

    public const DEFAULT_COLOR = '#4f46e5';

    #[ORM\Column(length: 7)]
    private string $color = self::DEFAULT_COLOR;

    #[ORM\Column(length: 100)]
    private string $icon = self::DEFAULT_ICON;

    #[ORM\Column]
    private bool $fullAccess = false;

    #[ORM\Column(type: 'json')]
    private array $permissions = [];

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $dashboard = null;

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): static
    {
        $this->color = strtolower($color);

        return $this;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = trim($icon) ?: self::DEFAULT_ICON;

        return $this;
    }

    public function hasFullAccess(): bool
    {
        return $this->fullAccess;
    }

    public function setFullAccess(bool $fullAccess): static
    {
        $this->fullAccess = $fullAccess;

        return $this;
    }

    public function getPermissions(): array
    {
        return array_values(array_filter(
            AdminPermission::grantable(),
            fn (AdminPermission $permission): bool => in_array($permission->value, $this->permissions, true),
        ));
    }

    public function setPermissions(array $permissions): static
    {
        $this->permissions = array_values(array_unique(array_map(
            static fn (AdminPermission $permission): string => $permission->value,
            array_filter($permissions, static fn (AdminPermission $permission): bool => $permission->isGrantable()),
        )));

        return $this;
    }

    public function getDashboard(): array
    {
        if ($this->dashboard === null) {
            return DashboardWidget::defaults($this->fullAccess);
        }

        return array_values(array_filter(
            DashboardWidget::cases(),
            fn (DashboardWidget $widget): bool => in_array($widget->value, $this->dashboard, true),
        ));
    }

    public function setDashboard(array $widgets): static
    {
        $this->dashboard = array_values(array_unique(array_map(
            static fn (DashboardWidget $widget): string => $widget->value,
            $widgets,
        )));

        return $this;
    }

    public function grants(AdminPermission $permission): bool
    {
        return $this->fullAccess
            || ($permission->isGrantable() && in_array($permission->value, $this->permissions, true));
    }
}
