<?php

declare(strict_types=1);

namespace App\Shared\Translation;

use App\Entity\WebsiteLocale;
use App\Repository\WebsiteLocaleRepository;
use App\Shared\Exception\NotFoundException;
use App\Website\WebsiteContext;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ContentLocales
{
    public function __construct(
        private WebsiteContext $website,
        private WebsiteLocaleRepository $locales,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function all(): array
    {
        return $this->locales->findAllOrdered();
    }

    public function source(): string
    {
        return $this->website->defaultLocale()?->getCode() ?? $this->translator->getDefaultLocale();
    }

    public function get(string $code): WebsiteLocale
    {
        return $this->locales->findOneByCode($code) ?? throw new NotFoundException('locale.not_found');
    }

    public function missing(TranslatableInterface $entity): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (WebsiteLocale $locale): bool => $entity->getTranslation($locale->getCode()) === null,
        ));
    }
}
