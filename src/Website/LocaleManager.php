<?php

declare(strict_types=1);

namespace App\Website;

use App\Entity\WebsiteLocale;
use App\Helper\StringHelper;
use App\Repository\WebsiteLocaleRepository;
use App\Service\FormatContext;
use App\Shared\Enum\TextDirection;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;
use Collator;
use Locale;
use NeoPHP\Package\Translation\TranslationManagerInterface;
use ResourceBundle;

class LocaleManager
{
    public function __construct(
        private WebsiteLocaleRepository $locales,
        private ContentLocales $content,
        private TranslationManagerInterface $translator,
        private FormatContext $format,
        private PositionSorter $sorter,
    ) {
    }

    public function find(int $id): WebsiteLocale
    {
        return $this->locales->find($id) ?? throw new NotFoundException('locale.not_found');
    }

    public function available(): array
    {
        $display = $this->format->locale();
        $used = array_map(static fn (WebsiteLocale $locale): string => $locale->getCode(), $this->locales->findAll());
        $choices = [];

        foreach (ResourceBundle::getLocales('') ?: [] as $code) {
            if (strlen($code) === 2 && !in_array($code, $used, true)) {
                $choices[StringHelper::ucfirst(Locale::getDisplayName($code, $display)) . ' (' . $code . ')'] = $code;
            }
        }

        $collator = new Collator($display);
        uksort($choices, static fn (string $a, string $b): int => $collator->compare($a, $b));

        return $choices;
    }

    public function create(array $data): WebsiteLocale
    {
        $locale = (new WebsiteLocale())->setCode((string) $data['code']);

        if ($this->locales->findOneByCode($locale->getCode()) !== null) {
            throw new BadRequestException('locale.already_added');
        }

        $locale->setPosition($this->sorter->next($this->locales));
        $this->apply($locale, $data);

        return $locale;
    }

    public function data(WebsiteLocale $locale): array
    {
        return [
            'textDirection' => $locale->getTextDirection()?->value,
            'enabled' => $locale->isEnabled(),
        ];
    }

    public function update(WebsiteLocale $locale, array $data): void
    {
        if (!$data['enabled']) {
            $this->assertNotRequired($locale);
        }

        $this->apply($locale, $data);
    }

    public function delete(WebsiteLocale $locale): void
    {
        $this->assertNotRequired($locale);
        $this->locales->delete($locale, true);
    }

    public function isRequired(WebsiteLocale $locale): bool
    {
        return in_array($locale->getCode(), [$this->content->source(), $this->translator->getDefaultLocale()], true);
    }

    private function apply(WebsiteLocale $locale, array $data): void
    {
        $this->locales->save(
            $locale
                ->setTextDirection(TextDirection::tryFrom((string) ($data['textDirection'] ?? '')))
                ->setEnabled((bool) $data['enabled']),
            true,
        );
    }

    private function assertNotRequired(WebsiteLocale $locale): void
    {
        if ($this->isRequired($locale)) {
            throw new BadRequestException('locale.required');
        }
    }
}
