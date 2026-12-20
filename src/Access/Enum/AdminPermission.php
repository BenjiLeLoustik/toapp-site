<?php

declare(strict_types=1);

namespace App\Access\Enum;

enum AdminPermission: string
{
    case Events = 'admin.events';
    case Establishments = 'admin.establishments';
    case Reservations = 'admin.reservations';
    case Reports = 'admin.reports';
    case MemberReports = 'admin.member_reports';
    case Categories = 'admin.categories';
    case Users = 'admin.users';
    case Reviews = 'admin.reviews';
    case Articles = 'admin.articles';
    case BlogCategories = 'admin.blog_categories';
    case Newsletters = 'admin.newsletters';
    case Subscribers = 'admin.subscribers';
    case Pages = 'admin.pages';
    case Contacts = 'admin.contacts';
    case ContactSubjects = 'admin.contact_subjects';
    case ContactDetails = 'admin.contact_details';
    case ContactSettings = 'admin.contact_settings';
    case Cities = 'admin.cities';
    case Countries = 'admin.countries';
    case Locales = 'admin.locales';
    case Translations = 'admin.translations';
    case Config = 'admin.config';
    case Currencies = 'admin.currencies';
    case SocialLinks = 'admin.social_links';
    case Maintenances = 'admin.maintenances';
    case Roles = 'admin.roles';
    case Logs = 'admin.logs';
    case Activity = 'admin.activity';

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
            self::Events, self::Establishments, self::Reservations, self::Reports, self::MemberReports, self::Categories, self::Users, self::Reviews => 'activity',
            self::Articles, self::BlogCategories, self::Newsletters, self::Subscribers, self::Pages => 'content',
            self::Contacts, self::ContactSubjects, self::ContactDetails, self::ContactSettings => 'contact',
            self::Cities, self::Countries => 'places',
            self::Locales, self::Translations => 'languages',
            self::Config, self::Currencies, self::SocialLinks, self::Maintenances, self::Roles, self::Logs, self::Activity => 'website',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Events => 'calendar-days',
            self::Establishments => 'store',
            self::Reservations => 'ticket',
            self::Reports => 'siren',
            self::MemberReports => 'user-x',
            self::Reviews => 'star',
            self::Currencies => 'coins',
            self::Contacts => 'inbox',
            self::ContactSubjects => 'messages-square',
            self::ContactDetails => 'contact',
            self::ContactSettings => 'settings-2',
            self::Categories => 'tags',
            self::Users => 'users',
            self::Articles => 'newspaper',
            self::BlogCategories => 'tag',
            self::Newsletters => 'mails',
            self::Subscribers => 'at-sign',
            self::Pages => 'file-text',
            self::Cities => 'map-pin',
            self::Countries => 'flag',
            self::Locales => 'languages',
            self::Translations => 'book-open-text',
            self::Config => 'settings',
            self::SocialLinks => 'share-2',
            self::Maintenances => 'wrench',
            self::Roles => 'shield-check',
            self::Logs => 'scroll-text',
            self::Activity => 'history',
        };
    }

    public function route(): string
    {
        return match ($this) {
            self::Events => 'admin_event_index',
            self::Establishments => 'admin_establishment_index',
            self::Reservations => 'admin_reservation_index',
            self::Reports => 'admin_report_index',
            self::MemberReports => 'admin_member_report_index',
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
            self::Newsletters => 'admin_newsletter_index',
            self::Subscribers => 'admin_subscriber_index',
            self::Pages => 'admin_page_index',
            self::Cities => 'admin_city_index',
            self::Countries => 'admin_country_index',
            self::Locales => 'admin_locale_index',
            self::Translations => 'admin_translation_index',
            self::Config => 'admin_config_edit',
            self::SocialLinks => 'admin_social_link_index',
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
