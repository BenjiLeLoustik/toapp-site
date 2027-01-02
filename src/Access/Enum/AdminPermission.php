<?php

declare(strict_types=1);

namespace App\Access\Enum;

use App\Icon\Enum\Icon;

enum AdminPermission: string
{
    case Events = 'admin.events';
    case Categories = 'admin.categories';
    case Reservations = 'admin.reservations';
    case Reports = 'admin.reports';
    case Reviews = 'admin.reviews';
    case Users = 'admin.users';
    case MemberReports = 'admin.member_reports';
    case Wallets = 'admin.wallets';
    case Memberships = 'admin.memberships';
    case MembershipPlans = 'admin.membership_plans';
    case StoreOrders = 'admin.store_orders';
    case StoreProducts = 'admin.store_products';
    case StoreCoupons = 'admin.store_coupons';
    case StoreCategories = 'admin.store_categories';
    case StoreZones = 'admin.store_zones';
    case TikoPurchases = 'admin.tiko_purchases';
    case TikoWithdrawals = 'admin.tiko_withdrawals';
    case Expenses = 'admin.expenses';
    case TikoPacks = 'admin.tiko_packs';
    case Boosts = 'admin.boosts';
    case BoostOffers = 'admin.boost_offers';
    case ShopSettings = 'admin.shop_settings';
    case Establishments = 'admin.establishments';
    case EstablishmentTypes = 'admin.establishment_types';
    case EstablishmentAmenities = 'admin.establishment_amenities';
    case EstablishmentReviews = 'admin.establishment_reviews';
    case Providers = 'admin.providers';
    case ProviderCategories = 'admin.provider_categories';
    case ServiceRequests = 'admin.service_requests';
    case ProviderReviews = 'admin.provider_reviews';
    case Articles = 'admin.articles';
    case BlogCategories = 'admin.blog_categories';
    case Pages = 'admin.pages';
    case HelpArticles = 'admin.help_articles';
    case HelpCategories = 'admin.help_categories';
    case HelpStatistics = 'admin.help_statistics';
    case Subscribers = 'admin.subscribers';
    case Newsletters = 'admin.newsletters';
    case Contacts = 'admin.contacts';
    case ContactSubjects = 'admin.contact_subjects';
    case ContactDetails = 'admin.contact_details';
    case ContactSettings = 'admin.contact_settings';
    case Cities = 'admin.cities';
    case Countries = 'admin.countries';
    case Currencies = 'admin.currencies';
    case Locales = 'admin.locales';
    case Translations = 'admin.translations';
    case Roles = 'admin.roles';
    case SocialLinks = 'admin.social_links';
    case Icons = 'admin.icons';
    case Activity = 'admin.activity';
    case Logs = 'admin.logs';
    case Maintenances = 'admin.maintenances';
    case Config = 'admin.config';

    public const GROUPS = ['events', 'users', 'store', 'shop', 'professionals', 'providers', 'content', 'help', 'newsletters', 'contact', 'places', 'languages', 'administration', 'website'];

    public static function grantable(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $permission): bool => $permission->isGrantable()));
    }

    public static function fromRoute(string $route): ?self
    {
        foreach (self::cases() as $permission) {
            if (str_starts_with($route, $permission->section())) {
                return $permission;
            }
        }

        return null;
    }

    public static function recorded(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $permission): bool => $permission !== self::Activity));
    }

    public function isGrantable(): bool
    {
        return $this !== self::Roles;
    }

    public function key(): string
    {
        return substr($this->value, strlen('admin.'));
    }

    public function group(): string
    {
        return match ($this) {
            self::Events, self::Categories, self::Reservations, self::Reports, self::Reviews => 'events',
            self::Users, self::MemberReports, self::Wallets, self::Memberships, self::MembershipPlans => 'users',
            self::StoreOrders, self::StoreProducts, self::StoreCoupons, self::StoreCategories, self::StoreZones => 'store',
            self::TikoPurchases, self::TikoWithdrawals, self::Expenses, self::TikoPacks, self::Boosts, self::BoostOffers, self::ShopSettings => 'shop',
            self::Establishments, self::EstablishmentTypes, self::EstablishmentAmenities, self::EstablishmentReviews => 'professionals',
            self::Providers, self::ProviderCategories, self::ServiceRequests, self::ProviderReviews => 'providers',
            self::Articles, self::BlogCategories, self::Pages => 'content',
            self::HelpArticles, self::HelpCategories, self::HelpStatistics => 'help',
            self::Subscribers, self::Newsletters => 'newsletters',
            self::Contacts, self::ContactSubjects, self::ContactDetails, self::ContactSettings => 'contact',
            self::Cities, self::Countries, self::Currencies => 'places',
            self::Locales, self::Translations => 'languages',
            self::Roles => 'administration',
            self::SocialLinks, self::Icons, self::Activity, self::Logs, self::Maintenances, self::Config => 'website',
        };
    }

    public function icon(): Icon
    {
        return match ($this) {
            self::Events => Icon::CalendarDays,
            self::Establishments => Icon::Store,
            self::Reservations => Icon::Ticket,
            self::Reports => Icon::Siren,
            self::MemberReports => Icon::UserX,
            self::Wallets => Icon::Wallet,
            self::Memberships => Icon::BadgeCheck,
            self::MembershipPlans => Icon::Crown,
            self::StoreOrders => Icon::ShoppingCart,
            self::StoreProducts => Icon::Package,
            self::StoreCoupons => Icon::Ticket,
            self::StoreCategories => Icon::Tags,
            self::StoreZones => Icon::Truck,
            self::TikoPurchases => Icon::Receipt,
            self::TikoWithdrawals => Icon::Landmark,
            self::Expenses => Icon::ScrollText,
            self::TikoPacks => Icon::ShoppingBag,
            self::Boosts => Icon::Rocket,
            self::BoostOffers => Icon::Tags,
            self::ShopSettings => Icon::Settings2,
            self::Reviews => Icon::Star,
            self::Currencies => Icon::Coins,
            self::Contacts => Icon::Inbox,
            self::ContactSubjects => Icon::MessagesSquare,
            self::ContactDetails => Icon::Contact,
            self::ContactSettings => Icon::Settings2,
            self::Categories => Icon::Tags,
            self::EstablishmentTypes => Icon::Shapes,
            self::EstablishmentAmenities => Icon::ListChecks,
            self::EstablishmentReviews => Icon::MessageSquareHeart,
            self::Providers => Icon::BriefcaseBusiness,
            self::ProviderCategories => Icon::Wrench,
            self::ServiceRequests => Icon::Handshake,
            self::ProviderReviews => Icon::MessageSquareHeart,
            self::Users => Icon::Users,
            self::Articles => Icon::Newspaper,
            self::BlogCategories => Icon::Tag,
            self::HelpArticles => Icon::CircleHelp,
            self::HelpCategories => Icon::Folder,
            self::HelpStatistics => Icon::ChartColumn,
            self::Newsletters => Icon::Mails,
            self::Subscribers => Icon::AtSign,
            self::Pages => Icon::FileText,
            self::Cities => Icon::MapPin,
            self::Countries => Icon::Flag,
            self::Locales => Icon::Languages,
            self::Translations => Icon::BookOpenText,
            self::Config => Icon::Settings,
            self::SocialLinks => Icon::Share2,
            self::Icons => Icon::Shapes,
            self::Maintenances => Icon::Wrench,
            self::Roles => Icon::ShieldCheck,
            self::Logs => Icon::ScrollText,
            self::Activity => Icon::History,
        };
    }

    public function route(): string
    {
        return match ($this) {
            self::Events => 'admin_event_index',
            self::Establishments => 'admin_establishment_index',
            self::EstablishmentTypes => 'admin_place_type_index',
            self::EstablishmentAmenities => 'admin_place_amenity_index',
            self::EstablishmentReviews => 'admin_place_review_index',
            self::Providers => 'admin_provider_index',
            self::ProviderCategories => 'admin_service_category_index',
            self::ServiceRequests => 'admin_service_request_index',
            self::ProviderReviews => 'admin_service_review_index',
            self::Reservations => 'admin_reservation_index',
            self::Reports => 'admin_report_index',
            self::MemberReports => 'admin_member_report_index',
            self::Wallets => 'admin_wallet_index',
            self::Memberships => 'admin_membership_index',
            self::MembershipPlans => 'admin_plan_index',
            self::StoreOrders => 'admin_store_order_index',
            self::StoreProducts => 'admin_store_product_index',
            self::StoreCoupons => 'admin_store_coupon_index',
            self::StoreCategories => 'admin_store_category_index',
            self::StoreZones => 'admin_store_zone_index',
            self::TikoPurchases => 'admin_tiko_purchase_index',
            self::TikoWithdrawals => 'admin_tiko_withdrawal_index',
            self::Expenses => 'admin_expense_index',
            self::TikoPacks => 'admin_tiko_pack_index',
            self::Boosts => 'admin_boost_index',
            self::BoostOffers => 'admin_offer_index',
            self::ShopSettings => 'admin_shop_edit',
            self::Reviews => 'admin_review_index',
            self::Currencies => 'admin_currency_index',
            self::Contacts => 'admin_contact_index',
            self::ContactSubjects => 'admin_subject_index',
            self::ContactDetails => 'admin_detail_index',
            self::ContactSettings => 'admin_inbox_edit',
            self::Categories => 'admin_category_index',
            self::Users => 'admin_user_index',
            self::Articles => 'admin_article_index',
            self::BlogCategories => 'admin_blog_category_index',
            self::HelpArticles => 'admin_help_article_index',
            self::HelpCategories => 'admin_help_category_index',
            self::HelpStatistics => 'admin_help_statistic_index',
            self::Newsletters => 'admin_newsletter_index',
            self::Subscribers => 'admin_subscriber_index',
            self::Pages => 'admin_page_index',
            self::Cities => 'admin_city_index',
            self::Countries => 'admin_country_index',
            self::Locales => 'admin_locale_index',
            self::Translations => 'admin_translation_index',
            self::Config => 'admin_config_edit',
            self::SocialLinks => 'admin_social_link_index',
            self::Icons => 'admin_icon_index',
            self::Maintenances => 'admin_maintenance_index',
            self::Roles => 'admin_role_index',
            self::Logs => 'admin_log_index',
            self::Activity => 'admin_activity_index',
        };
    }

    public function section(): string
    {
        return substr($this->route(), 0, (int) strrpos($this->route(), '_') + 1);
    }
}
