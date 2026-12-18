<?php

declare(strict_types=1);

namespace App\City;

use App\Entity\City;
use App\Repository\LocalityRepository;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Component\HttpClient\Exception\HttpClientException;
use NeoPHP\Component\HttpClient\HttpClientManagerInterface;

class CityImageFinder
{
    public const QUERY_MAX_LENGTH = 100;

    private const API_URL = 'https://commons.wikimedia.org/w/api.php';

    private const HEADERS = ['User-Agent' => 'CityImageFetcher/1.0'];

    private const IMAGE_HOSTS = ['upload.wikimedia.org', 'thumb.wikimedia.org'];

    private const SOURCE_PREFIX = 'https://commons.wikimedia.org/';

    private const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private const FILE_FILTER = 'filetype:bitmap';

    private const MIN_WIDTH = 1000;

    private const FILE_NAMESPACE = 6;

    private const PREVIEW_WIDTH = 500;

    private const IMAGE_WIDTH = 1600;

    private const MIN_RATIO = 1.1;

    private const MAX_RATIO = 2.4;

    private const RADIUS = 15;

    private const SEARCH_LIMIT = 24;

    private const TIMEOUT = 20;

    private const RETRY = ['max_retries' => 2, 'delay' => 1000, 'max_delay' => 4000];

    private const BUSY_ATTEMPTS = 3;

    private const BUSY_DELAY = 1_500_000;

    private const DIRECTORY = 'cities';

    public function __construct(
        private HttpClientManagerInterface $http,
        private LocalityRepository $localities,
        #[Autowire(param: 'kernel.cache_path')]
        private string $cachePath,
    ) {
    }

    public function search(City $city, string $query): array
    {
        $query = trim(mb_substr($query, 0, self::QUERY_MAX_LENGTH));
        $searches = $query === '' ? $this->defaultSearches($city) : $this->customSearches($query);
        $failure = null;

        foreach ($searches as $search) {
            try {
                $images = $this->searchFiles($search);
            } catch (RuntimeException $exception) {
                $failure = $exception;

                continue;
            }

            if ($images !== []) {
                return $images;
            }
        }

        if ($failure !== null) {
            throw $failure;
        }

        return [];
    }

    public function find(int $id): CityImage
    {
        $pages = $this->pages(['pageids' => $id] + $this->imageParameters(self::IMAGE_WIDTH));

        return $this->image($pages[0] ?? []) ?? throw new NotFoundException('city.image_not_found');
    }

    public function download(CityImage $image): string
    {
        $directory = $this->cachePath . '/' . self::DIRECTORY;

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $path = $directory . '/' . bin2hex(random_bytes(8));

        try {
            $response = $this->http->download($image->url, $path, [
                'timeout' => self::TIMEOUT,
                'headers' => self::HEADERS,
                'retry' => self::RETRY,
            ]);
        } catch (HttpClientException $exception) {
            $this->discard($path);

            throw new RuntimeException('city.image_unreachable', [], $exception);
        }

        if (!$response->isSuccessful()) {
            $this->discard($path);

            throw new RuntimeException('city.image_unreachable');
        }

        return $path;
    }

    public function discard(string $path): void
    {
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function defaultSearches(City $city): array
    {
        $name = str_replace('"', '', $city->getName());
        $area = str_replace('"', '', (string) $city->getArea());
        $locality = $this->localities->findNearest($city->getCountryCode(), $city->getName(), $city->getArea(), null)
            ?? $this->localities->findNearest($city->getCountryCode(), $city->getName(), null, null);
        $searches = [];

        if ($locality !== null) {
            $searches[] = sprintf('intitle:"%s" nearcoord:%dkm,%F,%F', $name, self::RADIUS, $locality->getLatitude(), $locality->getLongitude());
        }

        $searches[] = $area === '' ? sprintf('intitle:"%s"', $name) : sprintf('"%s" "%s"', $name, $area);

        return $searches;
    }

    private function customSearches(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}-]+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $titles = array_map(static fn (string $word): string => 'intitle:"' . $word . '"', $words);

        return $titles === [] ? [$query] : [$query, implode(' ', $titles)];
    }

    private function searchFiles(string $search): array
    {
        $pages = $this->pages([
            'generator' => 'search',
            'gsrnamespace' => self::FILE_NAMESPACE,
            'gsrlimit' => self::SEARCH_LIMIT,
            'gsrsearch' => self::FILE_FILTER . ' ' . $search,
        ] + $this->imageParameters(self::PREVIEW_WIDTH));

        usort($pages, fn (array $a, array $b): int => [!$this->isLandscape($a), $a['index'] ?? 0] <=> [!$this->isLandscape($b), $b['index'] ?? 0]);

        return array_values(array_filter(array_map(fn (array $page): ?CityImage => $this->image($page), $pages)));
    }

    private function imageParameters(int $width): array
    {
        return [
            'prop' => 'imageinfo',
            'iiprop' => 'url|mime|size|extmetadata',
            'iiurlwidth' => $width,
            'iiextmetadatafilter' => 'Artist|LicenseShortName',
        ];
    }

    private function isLandscape(array $page): bool
    {
        $info = $page['imageinfo'][0] ?? [];
        $ratio = (int) ($info['width'] ?? 0) / max(1, (int) ($info['height'] ?? 0));

        return $ratio >= self::MIN_RATIO && $ratio <= self::MAX_RATIO;
    }

    private function image(array $page): ?CityImage
    {
        $info = $page['imageinfo'][0] ?? null;

        if (!is_array($info) || (int) ($info['width'] ?? 0) < self::MIN_WIDTH || !in_array($info['mime'] ?? '', self::MIME_TYPES, true)) {
            return null;
        }

        $url = (string) ($info['thumburl'] ?? '');
        $source = (string) ($info['descriptionurl'] ?? '');

        if (
            parse_url($url, PHP_URL_SCHEME) !== 'https'
            || !in_array(parse_url($url, PHP_URL_HOST), self::IMAGE_HOSTS, true)
            || !str_starts_with($source, self::SOURCE_PREFIX)
        ) {
            return null;
        }

        return new CityImage(
            (int) $page['pageid'],
            (string) preg_replace('/^File:|\.\w+$/', '', (string) $page['title']),
            $url,
            $source,
            $this->text($info['extmetadata']['Artist']['value'] ?? null, 255),
            $this->text($info['extmetadata']['LicenseShortName']['value'] ?? null, 60),
        );
    }

    private function pages(array $parameters): array
    {
        for ($attempt = 1; $attempt <= self::BUSY_ATTEMPTS; $attempt++) {
            $data = $this->request($parameters);

            if (!isset($data['error'])) {
                return array_values((array) ($data['query']['pages'] ?? []));
            }

            if ($attempt < self::BUSY_ATTEMPTS) {
                usleep(self::BUSY_DELAY);
            }
        }

        throw new RuntimeException('city.image_unreachable');
    }

    private function request(array $parameters): array
    {
        try {
            return $this->http->request('GET', self::API_URL, [
                'query' => ['action' => 'query', 'format' => 'json', 'formatversion' => 2] + $parameters,
                'headers' => self::HEADERS,
                'timeout' => self::TIMEOUT,
                'retry' => self::RETRY,
            ])->toArray();
        } catch (HttpClientException $exception) {
            throw new RuntimeException('city.image_unreachable', [], $exception);
        }
    }

    private function text(mixed $html, int $length): ?string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : mb_strimwidth($text, 0, $length, '…', 'UTF-8');
    }
}
