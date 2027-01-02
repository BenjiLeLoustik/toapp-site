<?php

declare(strict_types=1);

namespace App\Reset;

use App\Entity\AdminRole;
use App\Entity\MembershipPlan;
use App\Entity\User;
use App\Entity\WebsiteConfig;
use App\Entity\WebsiteCurrency;
use App\Entity\WebsiteLocale;
use App\Entity\WebsitePage;
use App\Event\Enum\BoostFormat;
use App\Help\HelpStarter;
use App\Membership\Enum\PlanFeature;
use App\Page\Enum\PageType;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Package\Orm\OrmManagerInterface;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;

class DefaultContent
{
    public const ROOT_IDENTIFIER = 'root';

    public const ROOT_PASSWORD = 'root';

    public function __construct(
        private OrmManagerInterface $orm,
        private UserPasswordHasher $hasher,
        private HelpStarter $help,
        #[Autowire('%kernel.root_path%/defaults')]
        private string $directory,
    ) {
    }

    public function create(): void
    {
        $defaults = require $this->directory . '/site.php';

        $this->createWebsite($defaults['name'], $defaults['locale'], $defaults['currency']);
        $this->createPages($defaults['pages'], $defaults['locale']);
        $this->createPlans($defaults['locale']);
        $this->help->create($defaults['locale']);
        $this->createRoot($defaults['role'], $defaults['locale']);
    }

    private function createWebsite(string $name, string $localeCode, string $currencyCode): void
    {
        $locale = (new WebsiteLocale())->setCode($localeCode);
        $currency = (new WebsiteCurrency())->setCode($currencyCode);
        $this->orm->persist($locale);
        $this->orm->persist($currency);
        $this->orm->flush();

        $this->orm->persist(
            (new WebsiteConfig())
                ->setName($name)
                ->setDefaultLocale($locale)
                ->setDefaultCurrency($currency)
        );
        $this->orm->flush();
    }

    private function createPages(array $pages, string $locale): void
    {
        $position = 0;

        foreach ($pages as $code => [$title, $description]) {
            $type = PageType::from($code);
            $page = (new WebsitePage())
                ->setType($type)
                ->setPosition($position++)
                ->setEnabled($type->isLegal());
            $page->getOrCreateTranslation($locale)
                ->setTitle($title)
                ->setDescription($description)
                ->setContent($type->isLegal() ? $this->pageContent($code) : '');
            $this->orm->persist($page);
        }

        $this->orm->flush();
    }

    private function createPlans(string $locale): void
    {
        foreach (require $this->directory . '/plans.php' as $position => $data) {
            $plan = (new MembershipPlan())
                ->setIcon($data['icon'])
                ->setPrice($data['price'])
                ->setEventLimit($data['eventLimit'])
                ->setPageLimit($data['pageLimit'])
                ->setFeatures(array_map(PlanFeature::from(...), $data['features']))
                ->setEventFormat(BoostFormat::tryFrom((string) $data['eventFormat']))
                ->setStandard($data['standard'])
                ->setFeatured($data['featured'])
                ->setPosition($position)
                ->setEnabled(true);
            $plan->getOrCreateTranslation($locale)
                ->setName($data['name'])
                ->setDescription($data['description']);
            $this->orm->persist($plan);
        }

        $this->orm->flush();
    }

    private function pageContent(string $code): string
    {
        return trim((string) file_get_contents(sprintf('%s/pages/%s.md', $this->directory, $code)));
    }

    private function createRoot(array $defaults, string $locale): void
    {
        $role = (new AdminRole())
            ->setColor($defaults['color'])
            ->setIcon($defaults['icon'])
            ->setFullAccess(true);
        $role->getOrCreateTranslation($locale)
            ->setName($defaults['name'])
            ->setDescription($defaults['description']);
        $this->orm->persist($role);
        $this->orm->flush();

        $user = (new User())
            ->setEmail(self::ROOT_IDENTIFIER)
            ->setFirstName('Root')
            ->setAdminRole($role)
            ->acceptTerms();

        $this->orm->persist(
            $user
                ->setPassword($this->hasher->hashPassword($user, self::ROOT_PASSWORD))
                ->setPreferences([User::DEFAULT_PASSWORD => true])
        );
        $this->orm->flush();
    }
}
