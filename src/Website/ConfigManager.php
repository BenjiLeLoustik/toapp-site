<?php

declare(strict_types=1);

namespace App\Website;

use App\Entity\WebsiteConfig;
use App\Repository\WebsiteConfigRepository;
use App\Repository\WebsiteCurrencyRepository;
use App\Repository\WebsiteLocaleRepository;
use App\Service\ImageStorage;
use App\Shared\Enum\DistanceUnit;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Website\Period\Enum\Period;
use App\Website\Period\PeriodRange;
use DateTimeImmutable;
use NeoPHP\Component\Http\Request\UploadedFile;

class ConfigManager
{
    public const COMPANY_FIELDS = [
        'companyName', 'companyLegalForm', 'companyCapital', 'companySiret', 'companyRegister', 'companyVat',
        'companyAddress', 'companyPhone', 'publicationDirector', 'hostName', 'hostAddress', 'hostPhone',
    ];

    private const TIME_FORMAT = 'H:i';

    private const BRAND_DIRECTORY = 'uploads/brand';

    private const IMAGE_SIZES = [
        'logo' => [600, 240],
        'favicon' => [256, 256],
    ];

    public function __construct(
        private WebsiteConfigRepository $configs,
        private WebsiteLocaleRepository $locales,
        private WebsiteCurrencyRepository $currencies,
        private CurrencyManager $currencyManager,
        private ImageStorage $images,
    ) {
    }

    public function get(): WebsiteConfig
    {
        return $this->configs->current() ?? new WebsiteConfig();
    }

    public function data(WebsiteConfig $config): array
    {
        return [
            'name' => $config->getName(),
            'defaultLocale' => $config->getDefaultLocale()?->getCode(),
            'defaultCurrency' => $config->getDefaultCurrency()?->getCode(),
            'timezone' => $config->getTimezone(),
            'distanceUnit' => $config->getDistanceUnit()->value,
            'searchRadius' => $config->getSearchRadius(),
            'dayStart' => new DateTimeImmutable($config->getPeriodRange(Period::Day)->getStart()),
            'nightStart' => new DateTimeImmutable($config->getPeriodRange(Period::Night)->getStart()),
            ...$this->company($config),
        ];
    }

    public function update(WebsiteConfig $config, array $data, array $files = []): void
    {
        $locale = $this->locales->findOneByCode((string) $data['defaultLocale']);

        if ($locale === null || !$locale->isEnabled()) {
            throw new NotFoundException('locale.not_found');
        }

        $currency = $this->currencies->findOneByCode((string) ($data['defaultCurrency'] ?? ''));

        if ($currency === null || !$currency->isEnabled()) {
            throw new NotFoundException('currency.not_found');
        }

        $day = $data['dayStart']->format(self::TIME_FORMAT);
        $night = $data['nightStart']->format(self::TIME_FORMAT);

        if ($day === $night) {
            throw new BadRequestException('period.identical');
        }

        foreach (self::COMPANY_FIELDS as $field) {
            $config->{'set' . ucfirst($field)}($data[$field] ?? null);
        }

        if ($config->getDefaultCurrency()?->getId() !== $currency->getId()) {
            $this->currencyManager->rebase($currency);
        }

        $replaced = $this->applyImages($config, $data, $files);

        $this->configs->save(
            $config
                ->setName((string) $data['name'])
                ->setDefaultLocale($locale)
                ->setDefaultCurrency($currency)
                ->setTimezone((string) $data['timezone'])
                ->setDistanceUnit(DistanceUnit::from((string) $data['distanceUnit']))
                ->setSearchRadius((int) $data['searchRadius'])
                ->setPeriodRange(Period::Day, new PeriodRange($day, $night))
                ->setPeriodRange(Period::Night, new PeriodRange($night, $day)),
            true,
        );

        foreach ($replaced as $path) {
            $this->images->remove($path, self::BRAND_DIRECTORY);
        }
    }

    public function translation(WebsiteConfig $config, string $locale): array
    {
        $translation = $config->getTranslation($locale);

        return [
            'slogan' => $translation?->getSlogan(),
            'metaTitle' => $translation?->getMetaTitle(),
            'metaDescription' => $translation?->getMetaDescription(),
        ];
    }

    public function saveTranslation(WebsiteConfig $config, string $locale, array $data): void
    {
        $config->getOrCreateTranslation($locale)
            ->setSlogan($data['slogan'])
            ->setMetaTitle($data['metaTitle'])
            ->setMetaDescription($data['metaDescription']);
        $this->configs->save($config, true);
    }

    private function applyImages(WebsiteConfig $config, array $data, array $files): array
    {
        $replaced = [];

        foreach (self::IMAGE_SIZES as $name => [$width, $height]) {
            $file = $files[$name] ?? null;

            if (!$file instanceof UploadedFile && empty($data['remove' . ucfirst($name)])) {
                continue;
            }

            $replaced[] = $config->{'get' . ucfirst($name) . 'Path'}();
            $config->{'set' . ucfirst($name) . 'Path'}(
                $file instanceof UploadedFile ? $this->images->storeContained($file, self::BRAND_DIRECTORY, $width, $height) : null,
            );
        }

        return $replaced;
    }

    private function company(WebsiteConfig $config): array
    {
        $data = [];

        foreach (self::COMPANY_FIELDS as $field) {
            $data[$field] = $config->{'get' . ucfirst($field)}();
        }

        return $data;
    }
}
