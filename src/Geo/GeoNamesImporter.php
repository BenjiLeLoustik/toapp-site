<?php

declare(strict_types=1);

namespace App\Geo;

use App\Entity\Locality;
use App\Repository\WebsiteCountryRepository;
use App\Shared\Exception\RuntimeException;
use Closure;
use DateTimeImmutable;
use Generator;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Component\HttpClient\Exception\TransportException;
use NeoPHP\Component\HttpClient\HttpClientManagerInterface;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;
use Throwable;
use ZipArchive;

class GeoNamesImporter
{
    private const POSTAL_URL = 'https://download.geonames.org/export/zip/%s.zip';

    private const CITIES_URL = 'https://download.geonames.org/export/dump/cities500.zip';

    private const REGIONS_URL = 'https://download.geonames.org/export/dump/admin1CodesASCII.txt';

    private const PARTIAL_POSTAL_CODES = ['CA', 'NL', 'GB'];

    private const IGNORED_FEATURES = ['PPLX', 'PPLH', 'PPLQ', 'PPLW'];

    private const DIRECTORY = 'geonames';

    private const TIMEOUT = 180;

    private const BATCH_SIZE = 500;

    private const DOWNLOAD_SHARE = 45;

    private const READ_SHARE = 5;

    private const COLUMNS = ['country_code', 'postal_code', 'name', 'search', 'region', 'department', 'latitude', 'longitude'];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private HttpClientManagerInterface $http,
        private WebsiteCountryRepository $countries,
        #[Autowire(param: 'kernel.cache_path')]
        private string $cachePath,
    ) {
    }

    public function import(string $countryCode, ?Closure $progress = null): int
    {
        $countryCode = strtoupper($countryCode);

        if (preg_match('/^[A-Z]{2}$/', $countryCode) !== 1) {
            throw new RuntimeException('locality.import_failed', ['country' => $countryCode]);
        }

        try {
            $rows = $this->rows($countryCode, $progress);

            if ($rows !== []) {
                $this->store($countryCode, $rows, $progress);
                $this->date($countryCode);
            }
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (TransportException $exception) {
            throw new RuntimeException('locality.unreachable', ['country' => $countryCode], $exception);
        } catch (Throwable $exception) {
            throw new RuntimeException('locality.import_failed', ['country' => $countryCode], $exception);
        }

        if ($rows === []) {
            throw new RuntimeException('locality.empty', ['country' => $countryCode]);
        }

        return count($rows);
    }

    private function date(string $countryCode): void
    {
        $country = $this->countries->findOneBy(['code' => $countryCode]);

        if ($country !== null) {
            $this->countries->save($country->setLocalitiesImportedAt(new DateTimeImmutable()), true);
        }
    }

    private function rows(string $countryCode, ?Closure $progress): array
    {
        $source = in_array($countryCode, self::PARTIAL_POSTAL_CODES, true)
            ? $this->cities($countryCode, $progress)
            : $this->postalCodes($countryCode, $progress);
        $rows = [];

        foreach ($source as [$postalCode, $name, $region, $department, $latitude, $longitude]) {
            $search = Locality::normalize($name);

            if ($search === '') {
                continue;
            }

            $rows[implode('|', [$postalCode, $search, $department])] ??= [
                $countryCode,
                self::nullable($postalCode),
                $name,
                $search,
                self::nullable($region),
                self::nullable($department),
                (float) $latitude,
                (float) $longitude,
            ];
        }

        return array_values($rows);
    }

    private function postalCodes(string $countryCode, ?Closure $progress): Generator
    {
        foreach ($this->lines(sprintf(self::POSTAL_URL, $countryCode), $countryCode . '.txt', $countryCode, $progress) as $columns) {
            if (count($columns) < 11 || preg_match('/\bcedex\b/i', $columns[1] . ' ' . $columns[2]) === 1) {
                continue;
            }

            $postalCode = (string) preg_replace('/^[A-Z]{1,2}-(?=\d)/', '', trim($columns[1]));

            if (preg_match('/^\d+\s+\D/', $postalCode) === 1) {
                continue;
            }

            $name = trim((string) preg_replace('/\s+\d{1,2}(?:\s.*)?$/u', '', trim($columns[2])));

            yield [$postalCode, $name, $columns[3], $columns[5], $columns[9], $columns[10]];
        }
    }

    private function cities(string $countryCode, ?Closure $progress): Generator
    {
        $regions = $this->regions($countryCode);

        foreach ($this->lines(self::CITIES_URL, 'cities500.txt', $countryCode, $progress) as $columns) {
            if (count($columns) < 11 || $columns[8] !== $countryCode || in_array($columns[7], self::IGNORED_FEATURES, true)) {
                continue;
            }

            yield ['', trim($columns[1]), $regions[$columns[10]] ?? '', '', $columns[4], $columns[5]];
        }
    }

    private function regions(string $countryCode): array
    {
        $path = $this->download(self::REGIONS_URL, $countryCode);
        $regions = [];

        try {
            foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                $columns = explode("\t", $line);

                if (isset($columns[1]) && str_starts_with($columns[0], $countryCode . '.')) {
                    $regions[substr($columns[0], 3)] = $columns[1];
                }
            }
        } finally {
            unlink($path);
        }

        return $regions;
    }

    private function lines(string $url, string $entry, string $countryCode, ?Closure $progress): Generator
    {
        $path = $this->download($url, $countryCode, $progress);
        self::report($progress, 'read', self::DOWNLOAD_SHARE);
        $archive = new ZipArchive();

        try {
            $stream = $archive->open($path) === true ? $archive->getStream($entry) : false;

            if ($stream === false) {
                throw new RuntimeException('locality.archive_invalid', ['country' => $countryCode, 'file' => basename($url)]);
            }

            while (($line = fgets($stream)) !== false) {
                yield explode("\t", rtrim($line, "\r\n"));
            }

            fclose($stream);
            $archive->close();
        } finally {
            unlink($path);
        }
    }

    private function download(string $url, string $countryCode, ?Closure $progress = null): string
    {
        $directory = $this->cachePath . '/' . self::DIRECTORY;

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $path = $directory . '/' . $countryCode . '-' . basename($url);
        $response = $this->http->download($url, $path, [
            'timeout' => self::TIMEOUT,
            'on_progress' => static function (int $downloaded, ?int $total) use ($progress): void {
                self::report($progress, 'download', $total === null ? 0 : (int) (min(1, $downloaded / $total) * self::DOWNLOAD_SHARE));
            },
        ]);

        if (!$response->isSuccessful()) {
            if (is_file($path)) {
                unlink($path);
            }

            throw new RuntimeException(
                $response->getStatusCode() === 404 ? 'locality.file_missing' : 'locality.download_failed',
                ['country' => $countryCode, 'file' => basename($url), 'status' => $response->getStatusCode()]
            );
        }

        return $path;
    }

    private function store(string $countryCode, array $rows, ?Closure $progress): void
    {
        $connection = $this->entityManager->getConnection();
        $columns = implode(', ', array_map(static fn (string $column): string => '`' . $column . '`', self::COLUMNS));
        $placeholders = '(' . implode(', ', array_fill(0, count(self::COLUMNS), '?')) . ')';

        $connection->beginTransaction();

        try {
            $connection->executeStatement('DELETE FROM `locality` WHERE `country_code` = ?', [$countryCode]);

            $batches = array_chunk($rows, self::BATCH_SIZE);
            $start = self::DOWNLOAD_SHARE + self::READ_SHARE;

            foreach ($batches as $index => $batch) {
                self::report($progress, 'store', $start + intdiv($index * (100 - $start), count($batches)));
                $connection->executeStatement(
                    sprintf('INSERT INTO `locality` (%s) VALUES %s', $columns, implode(', ', array_fill(0, count($batch), $placeholders))),
                    array_merge(...$batch)
                );
            }

            $connection->commit();
        } catch (Throwable $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }

    private static function report(?Closure $progress, string $stage, int $percent): void
    {
        if ($progress !== null) {
            $progress($stage, $percent);
        }
    }

    private static function nullable(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}