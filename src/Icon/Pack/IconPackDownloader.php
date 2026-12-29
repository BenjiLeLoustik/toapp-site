<?php

declare(strict_types=1);

namespace App\Icon\Pack;

use App\Icon\Enum\IconPack;
use App\Icon\IconReference;
use App\Icon\SvgSanitizer;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\HttpClient\Exception\HttpClientException;
use NeoPHP\Component\HttpClient\HttpClientManagerInterface;

class IconPackDownloader
{
    public const URL_PATTERN = '#^https://(?:cdn\.jsdelivr\.net|unpkg\.com)/[\w@./+-]+$#';

    private const PACKAGE_URL = 'https://cdn.jsdelivr.net/npm/@iconify-json/%s/icons.json';

    private const DATA_FILE = 'icons.json';

    private const INFO_FILE = 'info.json';

    private const HEADERS = ['User-Agent' => 'IconPackInstaller/1.0'];

    private const TIMEOUT = 60;

    private const MAX_REDIRECTS = 2;

    private const MAX_SIZE = 20000000;

    private const NAME_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private const NAME_MAX_LENGTH = 80;

    private const SLUG_MAX_LENGTH = 40;

    private const DEFAULT_SIZE = 16;

    private const SAMPLES = 5;

    private const UNSUPPORTED = ['url(#', '<use', '<image', '<text'];

    public function __construct(
        private HttpClientManagerInterface $http,
        private SvgSanitizer $sanitizer,
    ) {
    }

    public function packageUrl(string $slug): string
    {
        return sprintf(self::PACKAGE_URL, $slug);
    }

    public function normalize(string $url): string
    {
        $url = trim($url);

        if (preg_match(self::URL_PATTERN, $url) !== 1 || str_contains($url, '..')) {
            throw new BadRequestException('icon_pack.invalid_url');
        }

        return str_ends_with($url, '.json') ? $url : rtrim($url, '/') . '/' . self::DATA_FILE;
    }

    public function download(string $url): array
    {
        $data = $this->fetch($url) ?? throw new RuntimeException('icon_pack.unreachable');
        $slug = (string) ($data['prefix'] ?? '');

        if (preg_match(self::NAME_PATTERN, $slug) !== 1 || strlen($slug) > self::SLUG_MAX_LENGTH || !is_array($data['icons'] ?? null)) {
            throw new BadRequestException('icon_pack.invalid_content');
        }

        if (IconPack::tryFrom($slug) !== null) {
            throw new BadRequestException('icon_pack.included');
        }

        $info = $data['info'] ?? $this->fetch(dirname($url) . '/' . self::INFO_FILE) ?? [];
        $svgs = $this->svgs($data, $slug, (bool) ($info['palette'] ?? false));

        if ($svgs === []) {
            throw new BadRequestException('icon_pack.invalid_content');
        }

        $samples = array_filter((array) ($info['samples'] ?? []), static fn (mixed $name): bool => is_string($name) && isset($svgs[$name]));

        return [
            'slug' => $slug,
            'name' => $this->text($info['name'] ?? null, 100) ?? $slug,
            'version' => $this->text($info['version'] ?? null, 30),
            'author' => $this->text($info['author']['name'] ?? null, 150),
            'license' => $this->text($info['license']['title'] ?? null, 100),
            'licenseUrl' => $this->link($info['license']['url'] ?? null),
            'samples' => array_slice([...array_values($samples), ...array_map(strval(...), array_keys(array_slice($svgs, 0, self::SAMPLES, true)))], 0, self::SAMPLES),
            'svgs' => $svgs,
        ];
    }

    private function fetch(string $url): ?array
    {
        try {
            $response = $this->http->get($url, [
                'headers' => self::HEADERS,
                'timeout' => self::TIMEOUT,
                'max_redirects' => self::MAX_REDIRECTS,
            ]);

            if (!$response->isSuccessful()) {
                return null;
            }

            $content = $response->getContent();
        } catch (HttpClientException) {
            return null;
        }

        if (strlen($content) > self::MAX_SIZE) {
            throw new BadRequestException('icon_pack.too_large');
        }

        $data = json_decode($content, true);

        return is_array($data) ? $data : null;
    }

    private function svgs(array $data, string $slug, bool $colored): array
    {
        $svgs = [];

        foreach ($data['icons'] as $name => $icon) {
            $name = (string) $name;

            if (!is_array($icon) || ($icon['hidden'] ?? false) || !$this->accepts($slug, $name)) {
                continue;
            }

            $svg = $this->svg($icon, $data, $colored);

            if ($svg !== null) {
                $svgs[$name] = $svg;
            }
        }

        foreach ((array) ($data['aliases'] ?? []) as $name => $alias) {
            $name = (string) $name;
            $parent = is_array($alias) && array_keys($alias) === ['parent'] ? (string) $alias['parent'] : '';

            if (isset($svgs[$parent]) && !isset($svgs[$name]) && $this->accepts($slug, $name)) {
                $svgs[$name] = $svgs[$parent];
            }
        }

        return $svgs;
    }

    private function accepts(string $slug, string $name): bool
    {
        return strlen($name) <= self::NAME_MAX_LENGTH
            && preg_match(self::NAME_PATTERN, $name) === 1
            && strlen(IconReference::format($slug, $name)) <= IconReference::MAX_LENGTH;
    }

    private function svg(array $icon, array $data, bool $colored): ?string
    {
        $body = (string) ($icon['body'] ?? '');

        foreach (self::UNSUPPORTED as $part) {
            if (str_contains($body, $part)) {
                return null;
            }
        }

        $viewBox = implode(' ', array_map(
            static fn (string $key, int $default): float => (float) ($icon[$key] ?? $data[$key] ?? $default),
            ['left', 'top', 'width', 'height'],
            [0, 0, self::DEFAULT_SIZE, self::DEFAULT_SIZE],
        ));

        return $this->sanitizer->sanitize(sprintf('<svg viewBox="%s">%s</svg>', $viewBox, $body), $colored);
    }

    private function text(mixed $value, int $max): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, $max) : null;
    }

    private function link(mixed $value): ?string
    {
        return is_string($value) && str_starts_with($value, 'https://') && strlen($value) <= 255 ? $value : null;
    }
}
