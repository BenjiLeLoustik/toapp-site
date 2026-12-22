<?php

declare(strict_types=1);

namespace App\Shared\Translation;

use App\Entity\WebsiteLocale;
use App\Repository\WebsiteLocaleRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\InvalidArgumentException;
use App\Shared\Exception\RuntimeException;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Package\Translation\Dumper\YamlDumper;
use NeoPHP\Package\Translation\Extractor\TranslationExtractor;
use NeoPHP\Package\Translation\TranslationManager;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class TranslationStorage
{
    private const KEY_PATTERN = '/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*$/';

    private ?array $locales = null;

    public function __construct(
        private TranslationManagerInterface $translator,
        private WebsiteLocaleRepository $websiteLocales,
        #[Autowire('%kernel.root_path%/var/translations')]
        private string $directory,
    ) {
    }

    public function loadRuntimeResources(): void
    {
        if (!is_dir($this->directory)) {
            return;
        }

        $files = scandir($this->directory) ?: [];
        sort($files);

        foreach ($files as $name) {
            $file = $this->directory . '/' . $name;
            $resource = TranslationManager::describe($file);

            if ($resource === null || !is_file($file)) {
                continue;
            }

            if (is_file($this->translator->getPath() . '/' . $name)) {
                $this->translator->addMessages($this->translator->loadFile($file), $resource['locale'], $resource['domain']);
            } else {
                $this->translator->addResource($file);
            }
        }
    }

    public function sourceLocale(): string
    {
        return $this->translator->getDefaultLocale();
    }

    public function locales(): array
    {
        return $this->locales ??= array_values(array_unique([
            $this->sourceLocale(),
            ...$this->translator->getLocales(),
            ...array_map(static fn (WebsiteLocale $locale): string => $locale->getCode(), $this->websiteLocales->findAllOrdered()),
        ]));
    }

    public function disabledLocales(): array
    {
        return array_values(array_diff($this->locales(), [$this->sourceLocale(), ...$this->translator->getLocales()]));
    }

    public function domains(): array
    {
        return array_values(array_filter(
            $this->translator->getDomains($this->sourceLocale()),
            fn (string $domain): bool => $this->source($domain) !== [],
        ));
    }

    public function source(string $domain): array
    {
        return $this->translator->getCatalogue($this->sourceLocale(), $domain);
    }

    public function messages(string $locale, string $domain): array
    {
        $this->assertKnown($locale, $domain);
        $translated = $this->translator->getCatalogue($locale, $domain);
        $messages = [];

        foreach ($this->source($domain) as $key => $source) {
            $messages[(string) $key] = [
                'source' => (string) $source,
                'message' => (string) ($translated[$key] ?? ''),
            ];
        }

        return $messages;
    }

    public function missing(string $locale, string $domain): array
    {
        return array_filter(
            $this->messages($locale, $domain),
            static fn (array $message): bool => trim($message['message']) === '' && trim($message['source']) !== '',
        );
    }

    public function undefined(): array
    {
        $paths = (array) ($this->translator->getConfig()['extract']['paths'] ?? []);
        $used = (new TranslationExtractor($this->translator->getDefaultDomain()))->extract($paths);
        $known = [];

        foreach ($this->translator->getDomains($this->sourceLocale()) as $domain) {
            $known += $this->source($domain);
        }

        $undefined = [];

        foreach ($used as $domain => $keys) {
            foreach ($keys as $key => $locations) {
                if (!isset($known[$key]) && preg_match(self::KEY_PATTERN, (string) $key) === 1) {
                    $undefined[] = [
                        'domain' => (string) $domain,
                        'key' => (string) $key,
                        'locations' => array_values(array_unique(array_map($this->relative(...), $locations))),
                    ];
                }
            }
        }

        return $undefined;
    }

    public function add(string $domain, string $key, string $message): ?string
    {
        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            throw new BadRequestException('translation.invalid_key');
        }

        if (isset($this->source($domain)[$key])) {
            throw new BadRequestException('translation.key_exists', [
                'key' => $key,
            ]);
        }

        return $this->store($this->sourceLocale(), $domain, [$key => $message])[$key] ?? null;
    }

    public function save(string $locale, string $domain, array $changes): array
    {
        $this->assertKnown($locale, $domain);

        return $this->store($locale, $domain, array_intersect_key($changes, $this->source($domain)));
    }

    private function store(string $locale, string $domain, array $changes): array
    {
        $file = sprintf('%s/%s.%s.yaml', $this->directory, $domain, $locale);
        $messages = is_file($file) ? $this->translator->loadFile($file) : [];
        $original = $this->original($locale, $domain);
        $errors = [];

        foreach ($changes as $key => $message) {
            $message = trim(str_replace(["\r\n", "\r"], "\n", (string) $message));
            $error = $message === '' ? null : $this->translator->getFormatter()->validate($message);

            if ($error !== null) {
                $errors[$key] = $error;
            } elseif ($message === '' || $message === ($original[$key] ?? null)) {
                unset($messages[$key]);
            } else {
                $messages[$key] = $message;
            }
        }

        if ($errors === []) {
            $this->write($file, (new YamlDumper())->dump($messages, $locale, $domain, $this->sourceLocale()));
            $this->translator->clearCache();
        }

        return $errors;
    }

    public function clear(): void
    {
        foreach (glob($this->directory . '/*.yaml') ?: [] as $file) {
            @unlink($file);
        }

        $this->translator->clearCache();
    }

    public function original(string $locale, string $domain): array
    {
        $messages = [];

        foreach ($this->translator->getResources($locale) as $resource) {
            if ($resource['domain'] === $domain && dirname($resource['file']) !== $this->directory) {
                $messages = array_replace($messages, $this->translator->loadFile($resource['file']));
            }
        }

        return $messages;
    }

    private function relative(string $location): string
    {
        $root = dirname($this->translator->getPath()) . '/';

        return str_starts_with($location, $root) ? substr($location, strlen($root)) : $location;
    }

    private function assertKnown(string $locale, string $domain): void
    {
        if (!in_array($locale, $this->locales(), true)) {
            throw new InvalidArgumentException('translation.locale_not_editable', [
                'locale' => $locale,
            ]);
        }

        if (!in_array($domain, $this->domains(), true)) {
            throw new InvalidArgumentException('translation.unknown_domain', [
                'domain' => $domain,
            ]);
        }
    }

    private function write(string $file, string $content): void
    {
        $directory = dirname($file);

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('translation.directory_not_created', [
                'directory' => $directory,
            ]);
        }

        $temporary = sprintf('%s.%s.tmp', $file, bin2hex(random_bytes(4)));

        if (file_put_contents($temporary, $content, LOCK_EX) === false || !rename($temporary, $file)) {
            @unlink($temporary);

            throw new RuntimeException('translation.file_not_written', [
                'file' => $file,
            ]);
        }
    }
}
