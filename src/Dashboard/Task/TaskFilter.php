<?php

declare(strict_types=1);

namespace App\Dashboard\Task;

use App\Dashboard\Task\Enum\AdminTaskPriority;
use NeoPHP\Component\Http\Request\Request;

class TaskFilter
{
    public const ALL = 'all';

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    public const NONE = 'none';

    public const MINE = 'me';

    public const SORT_RECENT = 'recent';

    public const SORT_DUE = 'due';

    public const SORT_UPDATED = 'updated';

    public const SORT_TITLE = 'title';

    public const SORTS = [self::SORT_RECENT, self::SORT_DUE, self::SORT_UPDATED, self::SORT_TITLE];

    private const QUERY_LENGTH = 100;

    public function __construct(
        public string $query = '',
        public ?string $space = null,
        public ?string $status = self::OPEN,
        public ?string $priority = null,
        public ?string $assignee = null,
        public string $sort = self::SORT_RECENT,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $query = $request->query;
        $id = static fn (string $value, array $keywords): ?string => in_array($value, $keywords, true) || ctype_digit($value) ? $value : null;
        $sort = $query->getString('sort');

        return new self(
            mb_substr(trim($query->getString('q')), 0, self::QUERY_LENGTH),
            $id($query->getString('space'), [self::NONE]),
            $query->has('status') ? ($id($query->getString('status'), [self::ALL, self::OPEN, self::CLOSED]) ?? self::OPEN) : self::OPEN,
            AdminTaskPriority::tryFrom($query->getString('priority'))?->value,
            $id($query->getString('assignee'), [self::NONE, self::MINE]),
            in_array($sort, self::SORTS, true) ? $sort : self::SORT_RECENT,
        );
    }

    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->query,
            'space' => $this->space,
            'status' => $this->status === self::OPEN ? null : $this->status,
            'priority' => $this->priority,
            'assignee' => $this->assignee,
            'sort' => $this->sort === self::SORT_RECENT ? null : $this->sort,
        ], static fn (?string $value): bool => $value !== null && $value !== '');
    }

    public function isFiltered(): bool
    {
        return array_diff_key($this->toQuery(), ['space' => true, 'sort' => true]) !== [];
    }
}
