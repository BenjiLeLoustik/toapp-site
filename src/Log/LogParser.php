<?php

declare(strict_types=1);

namespace App\Log;

use App\Log\Enum\LogLevel;
use DateTimeImmutable;
use Throwable;

class LogParser
{
    private const HEAD_PATTERN = '/^\[([^\]]+)\] ([A-Za-z0-9_-]+)\.([A-Z]+)(?: |$)/';

    private const CONTEXT_PATTERN = '/(?:^| )(?=\{"|\[)/';

    private const MAX_CANDIDATES = 200;

    public function head(string $line): ?array
    {
        if (preg_match(self::HEAD_PATTERN, $line, $match) !== 1) {
            return null;
        }

        $level = LogLevel::tryFrom(strtolower($match[3]));

        return $level === null ? null : [
            'date' => $match[1],
            'channel' => $match[2],
            'level' => $level,
            'length' => strlen($match[0]),
        ];
    }

    public function id(string $line): string
    {
        return hash('xxh128', rtrim($line));
    }

    public function parse(string $line, string $file): ?LogEntry
    {
        $head = $this->head($line);

        if ($head === null) {
            return null;
        }

        try {
            $date = new DateTimeImmutable($head['date']);
        } catch (Throwable) {
            return null;
        }

        [$message, $context] = $this->split(trim(mb_scrub(substr($line, $head['length']), 'UTF-8')));

        return new LogEntry($this->id($line), $date, $head['channel'], $head['level'], $message, $context, $file);
    }

    private function split(string $text): array
    {
        if (!str_ends_with($text, '}') && !str_ends_with($text, ']')) {
            return [$text, []];
        }

        preg_match_all(self::CONTEXT_PATTERN, $text, $matches, PREG_OFFSET_CAPTURE);

        foreach (array_slice($matches[0], 0, self::MAX_CANDIDATES) as [, $offset]) {
            $context = json_decode(ltrim(substr($text, $offset)), true);

            if (is_array($context)) {
                return [trim(substr($text, 0, $offset)), $context];
            }
        }

        return [$text, []];
    }
}
