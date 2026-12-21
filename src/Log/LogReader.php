<?php

declare(strict_types=1);

namespace App\Log;

use App\Shared\Exception\NotFoundException;
use App\Shared\Pagination\Page;
use Generator;
use NeoPHP\Component\Container\Attribute\Autowire;

class LogReader
{
    public const PER_PAGE = 25;

    private const FILE_PATTERN = '/^([A-Za-z0-9_-]+?)(?:-\d{4}.*)?\.log$/';

    public function __construct(
        private LogParser $parser,
        #[Autowire(config: 'framework.logger.settings.path')]
        private string $directory,
    ) {
    }

    public function channels(): array
    {
        $channels = array_values(array_unique(array_column($this->files(), 'channel')));
        sort($channels);

        return $channels;
    }

    public function paginate(LogFilter $filter, int $number, int $perPage = self::PER_PAGE): Page
    {
        $matches = $this->search($filter);
        $total = count($matches);
        $count = max(1, (int) ceil($total / $perPage));
        $number = min(max(1, $number), $count);
        $entries = [];

        foreach (array_slice($matches, ($number - 1) * $perPage, $perPage) as [, $file, $offset]) {
            $entries[] = $this->parser->parse($this->lineAt($file, $offset), basename($file));
        }

        return new Page(array_values(array_filter($entries)), $number, $count, $total, $perPage);
    }

    public function get(string $id): LogEntry
    {
        foreach ($this->files() as $file) {
            foreach ($this->lines($file['path']) as $line) {
                if ($this->parser->id($line) === $id) {
                    return $this->parser->parse($line, basename($file['path'])) ?? throw new NotFoundException('log.not_found');
                }
            }
        }

        throw new NotFoundException('log.not_found');
    }

    public function channelLines(string $channel): Generator
    {
        foreach (array_reverse($this->files()) as $file) {
            if ($file['channel'] !== $channel) {
                continue;
            }

            foreach ($this->lines($file['path']) as $line) {
                yield $line;
            }
        }
    }

    private function search(LogFilter $filter): array
    {
        $since = $filter->getPeriod()?->since();
        $limit = $since?->format('Y-m-d') ?? '';
        $matches = [];

        foreach ($this->files() as $file) {
            if ($filter->getChannel() !== '' && $filter->getChannel() !== $file['channel']) {
                continue;
            }

            if ($since !== null && $file['modified'] < $since->getTimestamp()) {
                continue;
            }

            foreach ($this->lines($file['path']) as $offset => $line) {
                $head = $this->parser->head($line);

                if ($head === null || $head['date'] < $limit || !$this->matches($filter, $head, $line)) {
                    continue;
                }

                $matches[] = [$head['date'], $file['path'], $offset];
            }
        }

        usort($matches, static fn (array $a, array $b): int => [$b[0], $b[1], $b[2]] <=> [$a[0], $a[1], $a[2]]);

        return $matches;
    }

    private function matches(LogFilter $filter, array $head, string $line): bool
    {
        if (!$filter->accepts($head['level'])) {
            return false;
        }

        return $filter->getQuery() === '' || mb_stripos($line, $filter->getQuery()) !== false;
    }

    private function files(): array
    {
        $files = [];

        foreach (is_dir($this->directory) ? (scandir($this->directory, SCANDIR_SORT_DESCENDING) ?: []) : [] as $name) {
            $path = $this->directory . '/' . $name;

            if (preg_match(self::FILE_PATTERN, $name, $match) === 1 && is_file($path) && is_readable($path)) {
                $files[] = ['path' => $path, 'channel' => $match[1], 'modified' => (int) filemtime($path)];
            }
        }

        return $files;
    }

    private function lines(string $path): Generator
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return;
        }

        try {
            $offset = 0;

            while (($line = fgets($handle)) !== false) {
                yield $offset => $line;
                $offset += strlen($line);
            }
        } finally {
            fclose($handle);
        }
    }

    private function lineAt(string $path, int $offset): string
    {
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            return '';
        }

        try {
            return fseek($handle, $offset) === 0 ? (string) fgets($handle) : '';
        } finally {
            fclose($handle);
        }
    }
}
