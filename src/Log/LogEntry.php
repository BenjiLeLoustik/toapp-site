<?php

declare(strict_types=1);

namespace App\Log;

use App\Log\Enum\LogLevel;
use DateTimeImmutable;

class LogEntry
{
    private const UNCAUGHT_PATTERN = '/^Uncaught ([\\\\\w]+): /';

    private const REQUEST_PATTERN = '/ \([A-Z]+ \/\S*\)$/';

    private const DATABASE_PATTERN = '/^.*?SQLSTATE\[\w+\](?: \[\d+\])?:? */s';

    public function __construct(
        private string $id,
        private DateTimeImmutable $date,
        private string $channel,
        private LogLevel $level,
        private string $message,
        private array $context,
        private string $file,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getDate(): DateTimeImmutable
    {
        return $this->date;
    }

    public function getChannel(): string
    {
        return $this->channel;
    }

    public function getLevel(): LogLevel
    {
        return $this->level;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public function getFile(): string
    {
        return $this->file;
    }

    public function getRequest(): ?string
    {
        $path = $this->text('path') ?? $this->text('url');

        return $path === null ? null : trim($this->text('method') . ' ' . $path);
    }

    public function getExceptionClass(): ?string
    {
        return $this->exception('class');
    }

    public function getSummary(): string
    {
        $patterns = [self::UNCAUGHT_PATTERN, self::REQUEST_PATTERN, self::DATABASE_PATTERN];

        return trim((string) preg_replace($patterns, '', $this->message)) ?: $this->message;
    }

    public function getType(): ?string
    {
        $class = preg_match(self::UNCAUGHT_PATTERN, $this->message, $match) === 1
            ? $match[1]
            : $this->text('class') ?? $this->getExceptionClass();

        return $class === null ? null : substr((string) strrchr('\\' . $class, '\\'), 1);
    }

    public function getExceptionFile(): ?string
    {
        return $this->exception('file');
    }

    public function getJson(): string
    {
        return $this->context === [] ? '' : (string) json_encode(
            $this->context,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR,
        );
    }

    private function text(string $key): ?string
    {
        $value = $this->context[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function exception(string $key): ?string
    {
        $exception = $this->context['exception'] ?? null;
        $value = is_array($exception) ? $exception[$key] ?? null : null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
