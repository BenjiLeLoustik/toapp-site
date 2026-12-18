<?php

declare(strict_types=1);

namespace App\Activity;

use App\Access\Enum\AdminPermission;
use App\Activity\Enum\ActivityType;
use App\Entity\AdminRole;
use App\Log\Enum\LogPeriod;

class ActivityFilter
{
    public function __construct(
        private string $query = '',
        private ?ActivityType $type = null,
        private ?AdminPermission $section = null,
        private ?AdminRole $role = null,
        private ?LogPeriod $period = null,
    ) {
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getType(): ?ActivityType
    {
        return $this->type;
    }

    public function getSection(): ?AdminPermission
    {
        return $this->section;
    }

    public function getRole(): ?AdminRole
    {
        return $this->role;
    }

    public function getPeriod(): ?LogPeriod
    {
        return $this->period;
    }

    public function isActive(): bool
    {
        return $this->parameters() !== [];
    }

    public function parameters(): array
    {
        return array_filter([
            'q' => $this->query,
            'type' => $this->type?->value ?? '',
            'section' => $this->section?->key() ?? '',
            'role' => (string) $this->role?->getId(),
            'period' => $this->period?->value ?? '',
        ], static fn (string $value): bool => $value !== '');
    }
}
