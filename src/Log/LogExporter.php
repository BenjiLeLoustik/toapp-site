<?php

declare(strict_types=1);

namespace App\Log;

use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use DateTimeInterface;
use ZipArchive;

class LogExporter
{
    private const DATE_FORMAT = 'Y-m-d';

    public function __construct(
        private LogReader $logs,
        private LogParser $parser,
    ) {
    }

    public function all(): LogExport
    {
        return $this->export($this->logs->channels(), null, null, null);
    }

    public function filtered(array $channels, array $levels, ?DateTimeInterface $from, ?DateTimeInterface $to): LogExport
    {
        if ($channels === []) {
            throw new BadRequestException('log.no_channel');
        }

        if ($levels === []) {
            throw new BadRequestException('log.no_level');
        }

        if ($from !== null && $to !== null && $from > $to) {
            throw new BadRequestException('log.invalid_period');
        }

        return $this->export($channels, $levels, $from?->format(self::DATE_FORMAT), $to?->format(self::DATE_FORMAT));
    }

    private function export(array $channels, ?array $levels, ?string $from, ?string $to): LogExport
    {
        $files = [];
        $date = date(self::DATE_FORMAT);

        try {
            foreach ($channels as $channel) {
                $files[$channel] = $this->temporaryFile();

                if (!$this->write($files[$channel], $channel, $levels, $from, $to)) {
                    unlink($files[$channel]);
                    unset($files[$channel]);
                }
            }

            if ($files === []) {
                throw new BadRequestException('log.nothing_to_export');
            }

            if (count($channels) === 1) {
                $channel = array_key_first($files);
                $path = $files[$channel];
                $files = [];

                return new LogExport($path, sprintf('%s-%s.log', $channel, $date), 'text/plain; charset=UTF-8');
            }

            return new LogExport($this->compress($files), sprintf('logs-%s.zip', $date), 'application/zip');
        } finally {
            array_map(unlink(...), $files);
        }
    }

    private function write(string $path, string $channel, ?array $levels, ?string $from, ?string $to): bool
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('log.export_failed');
        }

        $written = false;
        $kept = $levels === null && $from === null && $to === null;

        try {
            foreach ($this->logs->channelLines($channel) as $line) {
                $head = $this->parser->head($line);

                if ($head !== null) {
                    $day = substr($head['date'], 0, 10);
                    $kept = ($levels === null || in_array($head['level'], $levels, true))
                        && ($from === null || $day >= $from)
                        && ($to === null || $day <= $to);
                }

                if (!$kept) {
                    continue;
                }

                if (fwrite($handle, rtrim($line, "\r\n") . "\n") === false) {
                    throw new RuntimeException('log.export_failed');
                }

                $written = true;
            }
        } finally {
            fclose($handle);
        }

        return $written;
    }

    private function compress(array $files): string
    {
        $path = $this->temporaryFile();
        $archive = new ZipArchive();

        if ($archive->open($path, ZipArchive::OVERWRITE) !== true) {
            unlink($path);

            throw new RuntimeException('log.export_failed');
        }

        foreach ($files as $channel => $file) {
            $archive->addFile($file, $channel . '.log');
        }

        if (!$archive->close()) {
            unlink($path);

            throw new RuntimeException('log.export_failed');
        }

        return $path;
    }

    private function temporaryFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'logs');

        return $path === false ? throw new RuntimeException('log.export_failed') : $path;
    }
}
