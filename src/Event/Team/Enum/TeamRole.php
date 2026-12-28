<?php

declare(strict_types=1);

namespace App\Event\Team\Enum;

enum TeamRole: string
{
    case Scanner = 'scanner';
    case Manager = 'manager';
    case Owner = 'owner';

    public static function assignable(): array
    {
        return [self::Manager, self::Scanner];
    }

    public function covers(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    public function isOwner(): bool
    {
        return $this === self::Owner;
    }

    public function canManage(): bool
    {
        return $this->covers(self::Manager);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Scanner => 'scan-qr-code',
            self::Manager => 'user-cog',
            self::Owner => 'crown',
        };
    }

    private function rank(): int
    {
        return match ($this) {
            self::Scanner => 1,
            self::Manager => 2,
            self::Owner => 3,
        };
    }
}
