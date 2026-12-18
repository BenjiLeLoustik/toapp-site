<?php

declare(strict_types=1);

namespace App\Page;

use App\Entity\WebsiteConfig;
use App\Website\WebsiteContext;

class PageContent
{
    private const VARIABLE_PATTERN = '/\{([a-z_]+)\}/';

    private const HEADING_PATTERN = '/^(#{1,6})\s/';

    private const SPECIAL_CHARACTERS = '/([\\\\`*_{}\[\]<>#|~])/';

    private ?array $variables = null;

    public function __construct(
        private WebsiteContext $website,
    ) {
    }

    public function variables(): array
    {
        return $this->variables ??= $this->load();
    }

    public function missing(string $content): array
    {
        $variables = $this->variables();

        return array_values(array_filter(
            $this->names($content),
            static fn (string $name): bool => ($variables[$name] ?? null) === '',
        ));
    }

    public function fill(string $content): string
    {
        $variables = $this->variables();
        $lines = [];
        $removed = false;

        foreach (array_reverse(preg_split('/\R/', $content) ?: []) as $line) {
            if ($this->missing($line) !== []) {
                $removed = true;

                continue;
            }

            if (preg_match(self::HEADING_PATTERN, $line, $heading) === 1) {
                if ($removed && $this->isEmptySection($lines, strlen($heading[1]))) {
                    continue;
                }

                $removed = false;
            }

            $lines[] = $line;
        }

        return (string) preg_replace_callback(
            self::VARIABLE_PATTERN,
            fn (array $match): string => isset($variables[$match[1]]) ? $this->escape($variables[$match[1]]) : $match[0],
            implode("\n", array_reverse($lines)),
        );
    }

    private function isEmptySection(array $following, int $level): bool
    {
        foreach (array_reverse($following) as $line) {
            if (trim($line) !== '') {
                return preg_match(self::HEADING_PATTERN, $line, $heading) === 1 && strlen($heading[1]) <= $level;
            }
        }

        return true;
    }

    private function names(string $content): array
    {
        preg_match_all(self::VARIABLE_PATTERN, $content, $matches);

        return array_unique($matches[1]);
    }

    private function escape(string $value): string
    {
        return (string) preg_replace(self::SPECIAL_CHARACTERS, '\\\\$1', $value);
    }

    private function load(): array
    {
        $config = $this->website->config() ?? new WebsiteConfig();

        return array_map(static fn (?string $value): string => trim((string) preg_replace('/\s*\R\s*/', ', ', trim((string) $value))), [
            'site' => $this->website->name(),
            'email' => $this->website->contactEmail(),
            'company' => $config->getCompanyName(),
            'legal_form' => $config->getCompanyLegalForm(),
            'capital' => $config->getCompanyCapital(),
            'siret' => $config->getCompanySiret(),
            'register' => $config->getCompanyRegister(),
            'vat' => $config->getCompanyVat(),
            'address' => $config->getCompanyAddress(),
            'phone' => $config->getCompanyPhone(),
            'director' => $config->getPublicationDirector(),
            'host' => $config->getHostName(),
            'host_address' => $config->getHostAddress(),
            'host_phone' => $config->getHostPhone(),
        ]);
    }
}
