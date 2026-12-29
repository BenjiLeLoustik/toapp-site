<?php

declare(strict_types=1);

namespace App\Website;

use App\Cache\SiteCache;
use App\Entity\ContactSettings;
use App\Entity\WebsiteConfig;
use App\Entity\WebsiteConfigTranslation;
use App\Entity\WebsiteCountry;
use App\Entity\WebsiteCurrency;
use App\Entity\WebsiteLocale;
use App\Entity\WebsiteMaintenance;
use App\Helper\MoneyHelper;
use App\Repository\ContactSettingsRepository;
use App\Repository\WebsiteConfigRepository;
use App\Repository\WebsiteCountryRepository;
use App\Repository\WebsiteCurrencyRepository;
use App\Repository\WebsiteLocaleRepository;
use App\Repository\WebsiteMaintenanceRepository;
use App\Repository\WebsitePageRepository;
use App\Repository\WebsiteSocialLinkRepository;
use App\Shared\Enum\DistanceUnit;
use App\Shared\Enum\TextDirection;
use App\Website\Period\PeriodContext;
use BackedEnum;
use DateTimeImmutable;
use DateTimeZone;
use Locale;
use NeoPHP\Component\Config\ConfigManagerInterface;
use NeoPHP\Component\Cookie\CookieManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;
use ReflectionMethod;

class WebsiteContext
{
    private const PRICE_MARKER = '●';

    private array $loaded = [];

    private ?PeriodContext $period = null;

    public function __construct(
        private WebsiteConfigRepository $configs,
        private ContactSettingsRepository $contacts,
        private WebsiteLocaleRepository $locales,
        private WebsiteCurrencyRepository $currencies,
        private WebsiteCountryRepository $countries,
        private WebsiteMaintenanceRepository $maintenances,
        private WebsiteSocialLinkRepository $socialLinks,
        private WebsitePageRepository $pages,
        private TranslationManagerInterface $translator,
        private ConfigManagerInterface $appConfig,
        private CookieManagerInterface $cookies,
        private SiteCache $cache,
    ) {
    }

    public function config(): ?WebsiteConfig
    {
        return $this->once('config', fn (): ?WebsiteConfig => $this->cached('config', fn (): ?WebsiteConfig => $this->configs->current()));
    }

    public function translation(): ?WebsiteConfigTranslation
    {
        return $this->config()?->translate($this->translator->getLocale());
    }

    public function name(): string
    {
        return $this->config()?->getName() ?: (string) $this->appConfig->get('framework.app.name', '');
    }

    public function slogan(): ?string
    {
        return $this->translation()?->getSlogan();
    }

    public function metaTitle(): string
    {
        return $this->translation()?->getMetaTitle() ?: $this->name();
    }

    public function metaDescription(): ?string
    {
        return $this->translation()?->getMetaDescription() ?: $this->slogan();
    }

    public function contactEmail(): ?string
    {
        return $this->contact()?->getEmail();
    }

    public function replyEmail(): ?string
    {
        return $this->contact()?->isRepliesAllowed() ? $this->contactEmail() : null;
    }

    public function contact(): ?ContactSettings
    {
        return $this->once('contact', fn (): ?ContactSettings => $this->cached('contact', fn (): ?ContactSettings => $this->contacts->current()));
    }

    public function timezone(): string
    {
        return $this->config()?->getTimezone()
            ?: (string) $this->appConfig->get('framework.app.timezone', '')
                ?: date_default_timezone_get();
    }

    public function distanceUnit(): DistanceUnit
    {
        return $this->config()?->getDistanceUnit() ?? DistanceUnit::Kilometer;
    }

    public function searchRadius(): int
    {
        return $this->config()?->getSearchRadius() ?? 25;
    }

    public function logo(): ?string
    {
        return $this->config()?->getLogoPath();
    }

    public function favicon(): ?string
    {
        return $this->config()?->getFaviconPath();
    }

    public function socialLinks(): array
    {
        return $this->once('social_links', fn (): array => $this->cached('social_links', fn (): array => $this->socialLinks->findEnabled()));
    }

    public function pages(): array
    {
        return $this->once('pages', fn (): array => $this->cached('pages', fn (): array => $this->pages->findEnabled()));
    }

    public function locales(): array
    {
        return $this->once('locales', fn (): array => $this->cached('locales', fn (): array => $this->locales->findEnabled()));
    }

    public function locale(): ?WebsiteLocale
    {
        $current = $this->translator->getLocale();

        return $this->findLocale($current)
            ?? $this->findLocale((string) Locale::getPrimaryLanguage($current))
            ?? $this->defaultLocale();
    }

    public function defaultLocale(): ?WebsiteLocale
    {
        $default = $this->config()?->getDefaultLocale();

        return $default !== null && $default->isEnabled() ? $default : ($this->locales()[0] ?? null);
    }

    public function direction(): string
    {
        return ($this->locale()?->getDirection() ?? TextDirection::fromLocale($this->translator->getLocale()))->value;
    }

    public function hasManyLocales(): bool
    {
        return count($this->locales()) > 1;
    }

    public function findLocale(string $code): ?WebsiteLocale
    {
        foreach ($this->locales() as $locale) {
            if ($locale->getCode() === $code) {
                return $locale;
            }
        }

        return null;
    }

    public function currencies(): array
    {
        return $this->once('currencies', fn (): array => $this->cached('currencies', fn (): array => $this->currencies->findEnabled()));
    }

    public function currency(): ?WebsiteCurrency
    {
        return $this->defaultCurrency();
    }

    public function defaultCurrency(): ?WebsiteCurrency
    {
        $default = $this->config()?->getDefaultCurrency();

        return $default !== null && $default->isEnabled() ? $default : ($this->currencies()[0] ?? null);
    }

    public function currencySymbol(string $code): string
    {
        return $this->findCurrency($code)?->getSymbol() ?: MoneyHelper::symbol($code, $this->translator->getLocale());
    }

    public function priceMarker(string $code): string
    {
        return preg_match('/\p{Sc}/u', $this->currencySymbol($code), $matches) === 1 ? $matches[0] : self::PRICE_MARKER;
    }

    public function findCurrency(string $code): ?WebsiteCurrency
    {
        $code = strtoupper($code);

        foreach ($this->currencies() as $currency) {
            if ($currency->getCode() === $code) {
                return $currency;
            }
        }

        return null;
    }

    public function maintenance(): ?WebsiteMaintenance
    {
        return $this->once('maintenance', function (): ?WebsiteMaintenance {
            if (!$this->cache->isEnabled()) {
                return $this->maintenances->findActive();
            }

            $now = new DateTimeImmutable();

            foreach ($this->cached('maintenances', fn (): array => $this->maintenances->findEnabled()) as $maintenance) {
                if ($maintenance->isActive($now)) {
                    return $maintenance;
                }
            }

            return null;
        });
    }

    public function isUnderMaintenance(): bool
    {
        return $this->maintenance() !== null;
    }

    public function period(): PeriodContext
    {
        return $this->period ??= new PeriodContext($this, $this->cookies);
    }

    public function get(string $path, mixed $default = null): mixed
    {
        $value = $this;

        foreach (explode('.', $path) as $segment) {
            $value = $this->read($value, $segment);

            if ($value === null) {
                return $default;
            }
        }

        return $value instanceof BackedEnum ? $value->value : $value;
    }

    public function countries(): array
    {
        return $this->once('countries', fn (): array => $this->cached('countries', fn (): array => $this->countries->findEnabled()));
    }

    public function country(): ?WebsiteCountry
    {
        $location = (new DateTimeZone($this->period()->timezone()))->getLocation();

        return $this->findCountry((string) ($location['country_code'] ?? '')) ?? $this->defaultCountry();
    }

    public function defaultCountry(): ?WebsiteCountry
    {
        return $this->countries()[0] ?? null;
    }

    public function findCountry(string $code): ?WebsiteCountry
    {
        $code = strtoupper($code);

        foreach ($this->countries() as $country) {
            if ($country->getCode() === $code) {
                return $country;
            }
        }

        return null;
    }

    private function read(mixed $target, string $segment): mixed
    {
        if (is_array($target)) {
            return $target[$segment] ?? null;
        }

        if (!is_object($target)) {
            return null;
        }

        $name = lcfirst(str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $segment))));

        foreach ([$name, 'get' . ucfirst($name), 'is' . ucfirst($name), 'has' . ucfirst($name)] as $method) {
            if (!method_exists($target, $method)) {
                continue;
            }

            $reflection = new ReflectionMethod($target, $method);

            if ($reflection->isPublic() && !$reflection->isStatic() && $reflection->getNumberOfRequiredParameters() === 0) {
                return $target->$method();
            }
        }

        return null;
    }

    private function cached(string $key, callable $loader): mixed
    {
        return $this->cache->remember('website.' . $key, $loader, [SiteCache::TAG_WEBSITE]);
    }

    private function once(string $key, callable $loader): mixed
    {
        if (!array_key_exists($key, $this->loaded)) {
            $this->loaded[$key] = $loader();
        }

        return $this->loaded[$key];
    }
}