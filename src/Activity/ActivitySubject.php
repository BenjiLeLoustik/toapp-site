<?php

declare(strict_types=1);

namespace App\Activity;

use App\Access\Enum\AdminPermission;
use App\Entity\AdminRole;
use App\Entity\Article;
use App\Entity\ArticleCategory;
use App\Entity\BoostOffer;
use App\Entity\Category;
use App\Entity\City;
use App\Entity\ContactDetail;
use App\Entity\ContactMessage;
use App\Entity\ContactSubject;
use App\Entity\Establishment;
use App\Entity\EstablishmentAmenity;
use App\Entity\EstablishmentReview;
use App\Entity\EstablishmentType;
use App\Entity\Event;
use App\Entity\EventReport;
use App\Entity\EventReservation;
use App\Entity\Expense;
use App\Entity\HelpArticle;
use App\Entity\HelpCategory;
use App\Entity\MembershipPlan;
use App\Entity\Newsletter;
use App\Entity\NewsletterSubscriber;
use App\Entity\Product;
use App\Entity\ProductCategory;
use App\Entity\Provider;
use App\Entity\ProviderCategory;
use App\Entity\ProviderReview;
use App\Entity\ServiceRequest;
use App\Entity\ShippingZone;
use App\Entity\StoreCoupon;
use App\Entity\StoreOrder;
use App\Entity\TikoPack;
use App\Entity\TikoWithdrawal;
use App\Entity\User;
use App\Entity\UserReport;
use App\Entity\UserVote;
use App\Entity\WebsiteCountry;
use App\Entity\WebsiteCurrency;
use App\Entity\WebsiteIcon;
use App\Entity\WebsiteLocale;
use App\Entity\WebsiteMaintenance;
use App\Entity\WebsitePage;
use App\Entity\WebsiteSocialLink;
use App\Helper\MoneyHelper;
use App\Shared\Translation\ContentLocales;
use App\Wallet\TikoFormatter;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class ActivitySubject
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ContentLocales $locales,
    ) {
    }

    public function find(?AdminPermission $section, ?int $id): ?object
    {
        $class = $section === null ? null : $this->entityClass($section);

        return $class === null || $id === null ? null : $this->entityManager->getRepository($class)->find($id);
    }

    public function entityClass(AdminPermission $section): ?string
    {
        return match ($section) {
            AdminPermission::Events => Event::class,
            AdminPermission::Reports => EventReport::class,
            AdminPermission::Establishments => Establishment::class,
            AdminPermission::Reservations => EventReservation::class,
            AdminPermission::MemberReports => UserReport::class,
            AdminPermission::Reviews => UserVote::class,
            AdminPermission::Currencies => WebsiteCurrency::class,
            AdminPermission::Contacts => ContactMessage::class,
            AdminPermission::ContactDetails => ContactDetail::class,
            AdminPermission::ContactSubjects => ContactSubject::class,
            AdminPermission::Pages => WebsitePage::class,
            AdminPermission::SocialLinks => WebsiteSocialLink::class,
            AdminPermission::Icons => WebsiteIcon::class,
            AdminPermission::Categories => Category::class,
            AdminPermission::EstablishmentTypes => EstablishmentType::class,
            AdminPermission::EstablishmentAmenities => EstablishmentAmenity::class,
            AdminPermission::EstablishmentReviews => EstablishmentReview::class,
            AdminPermission::Providers => Provider::class,
            AdminPermission::ProviderCategories => ProviderCategory::class,
            AdminPermission::ServiceRequests => ServiceRequest::class,
            AdminPermission::ProviderReviews => ProviderReview::class,
            AdminPermission::Users, AdminPermission::Wallets, AdminPermission::Memberships => User::class,
            AdminPermission::MembershipPlans => MembershipPlan::class,
            AdminPermission::Expenses => Expense::class,
            AdminPermission::StoreOrders => StoreOrder::class,
            AdminPermission::StoreProducts => Product::class,
            AdminPermission::StoreCoupons => StoreCoupon::class,
            AdminPermission::StoreCategories => ProductCategory::class,
            AdminPermission::StoreZones => ShippingZone::class,
            AdminPermission::TikoPacks => TikoPack::class,
            AdminPermission::BoostOffers => BoostOffer::class,
            AdminPermission::TikoWithdrawals => TikoWithdrawal::class,
            AdminPermission::Articles => Article::class,
            AdminPermission::BlogCategories => ArticleCategory::class,
            AdminPermission::HelpArticles => HelpArticle::class,
            AdminPermission::HelpCategories => HelpCategory::class,
            AdminPermission::Newsletters => Newsletter::class,
            AdminPermission::Subscribers => NewsletterSubscriber::class,
            AdminPermission::Cities => City::class,
            AdminPermission::Countries => WebsiteCountry::class,
            AdminPermission::Locales => WebsiteLocale::class,
            AdminPermission::Maintenances => WebsiteMaintenance::class,
            AdminPermission::Roles => AdminRole::class,
            default => null,
        };
    }

    public function route(AdminPermission $section): ?string
    {
        return match ($section) {
            AdminPermission::Events, AdminPermission::Establishments, AdminPermission::Reservations, AdminPermission::Reports, AdminPermission::MemberReports, AdminPermission::Contacts, AdminPermission::Users, AdminPermission::Newsletters, AdminPermission::Providers, AdminPermission::ServiceRequests, AdminPermission::Wallets, AdminPermission::TikoWithdrawals, AdminPermission::StoreOrders => $section->section() . 'show',
            AdminPermission::Subscribers, AdminPermission::Reviews, AdminPermission::EstablishmentReviews, AdminPermission::ProviderReviews => null,
            default => $this->entityClass($section) === null ? null : $section->section() . 'edit',
        };
    }

    public function describe(object $entity): ?string
    {
        $name = match (true) {
            $entity instanceof Event => $entity->getTitle(),
            $entity instanceof EventReport => $entity->getEventTitle(),
            $entity instanceof EventReservation, $entity instanceof TikoWithdrawal, $entity instanceof StoreOrder => $entity->getReference(),
            $entity instanceof ProviderReview => $entity->getProvider()?->getName(),
            $entity instanceof ServiceRequest => $entity->getProviderName() . ' · ' . $entity->getEventTitle(),
            $entity instanceof UserReport => $entity->getTargetName(),
            $entity instanceof UserVote => $entity->getTarget()?->getFullName(),
            $entity instanceof Establishment, $entity instanceof Provider, $entity instanceof Expense, $entity instanceof Product, $entity instanceof ProductCategory, $entity instanceof ShippingZone => $entity->getName(),
            $entity instanceof EstablishmentReview => $entity->getEstablishment()?->getName(),
            $entity instanceof User => $entity->getFullName() ?: $entity->getEmail(),
            $entity instanceof Article, $entity instanceof HelpArticle, $entity instanceof WebsiteMaintenance, $entity instanceof WebsitePage => $entity->translate()?->getTitle(),
            $entity instanceof Category, $entity instanceof HelpCategory, $entity instanceof MembershipPlan, $entity instanceof EstablishmentType, $entity instanceof EstablishmentAmenity, $entity instanceof ProviderCategory, $entity instanceof ArticleCategory, $entity instanceof ContactSubject, $entity instanceof ContactDetail, $entity instanceof AdminRole => $entity->translate()?->getName(),
            $entity instanceof Newsletter => $entity->translate()?->getSubject(),
            $entity instanceof NewsletterSubscriber => $this->mask($entity->getEmail()),
            $entity instanceof City, $entity instanceof WebsiteSocialLink, $entity instanceof WebsiteIcon => $entity->getName(),
            $entity instanceof WebsiteCountry => $entity->getName($this->locales->source()),
            $entity instanceof WebsiteLocale => $entity->getNativeName(),
            $entity instanceof WebsiteCurrency, $entity instanceof StoreCoupon => $entity->getCode(),
            $entity instanceof TikoPack => MoneyHelper::fromMinor($entity->getTikos(), TikoFormatter::DECIMALS) . ' ' . TikoFormatter::SYMBOL,
            $entity instanceof BoostOffer => MoneyHelper::fromMinor($entity->getPrice(), TikoFormatter::DECIMALS) . ' ' . TikoFormatter::SYMBOL,
            default => null,
        };

        return $name === '' ? null : $name;
    }

    private function mask(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2) + ['', ''];

        return mb_substr($name, 0, 2) . '…@' . $domain;
    }
}
