<?php

declare(strict_types=1);

namespace App\Dashboard\Enum;

use App\Access\Enum\AdminPermission;
use App\Icon\Enum\Icon;

enum DashboardWidget: string
{
    case Shortcuts = 'shortcuts';
    case Revenue = 'revenue';
    case Reservations = 'reservations';
    case Places = 'places';
    case Users = 'users';
    case Events = 'events';
    case Articles = 'articles';
    case Subscribers = 'subscribers';
    case ReservationChart = 'reservation_chart';
    case UserChart = 'user_chart';
    case SubscriberChart = 'subscriber_chart';
    case OpenReports = 'open_reports';
    case RecentUsers = 'recent_users';
    case TopEvents = 'top_events';
    case TopCities = 'top_cities';
    case ReservationStatuses = 'reservation_statuses';
    case RecentEvents = 'recent_events';
    case RecentArticles = 'recent_articles';
    case RecentNewsletters = 'recent_newsletters';
    case TranslationProgress = 'translation_progress';
    case RecentErrors = 'recent_errors';
    case RecentActivity = 'recent_activity';
    case Todo = 'todo';

    public const ZONES = ['money', 'figures', 'charts', 'cards'];

    public static function defaults(bool $fullAccess): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $widget): bool => !$fullAccess || $widget->isEssential(),
        ));
    }

    public function permission(): ?AdminPermission
    {
        return match ($this) {
            self::Shortcuts, self::Todo => null,
            self::Revenue => AdminPermission::TikoPurchases,
            self::Users, self::UserChart, self::RecentUsers => AdminPermission::Users,
            self::OpenReports => AdminPermission::Reports,
            self::Articles, self::RecentArticles => AdminPermission::Articles,
            self::Subscribers, self::SubscriberChart, self::RecentNewsletters => AdminPermission::Newsletters,
            self::TranslationProgress => AdminPermission::Translations,
            self::RecentErrors => AdminPermission::Logs,
            self::RecentActivity => AdminPermission::Activity,
            default => AdminPermission::Events,
        };
    }

    public function zone(): string
    {
        return match ($this) {
            self::Revenue => 'money',
            self::Reservations, self::Places, self::Users, self::Events, self::Articles, self::Subscribers => 'figures',
            self::ReservationChart, self::UserChart, self::SubscriberChart => 'charts',
            default => 'cards',
        };
    }

    public function figure(): ?string
    {
        return match ($this) {
            self::Reservations, self::ReservationChart => 'reservation',
            self::Places => 'place',
            self::Users, self::UserChart => 'user',
            self::Events => 'event',
            self::Articles => 'article',
            self::Subscribers, self::SubscriberChart => 'subscriber',
            default => null,
        };
    }

    public function hasPeriod(): bool
    {
        return $this->figure() !== null
            || in_array($this, [self::Revenue, self::TopEvents, self::TopCities, self::ReservationStatuses], true);
    }

    public function icon(): Icon
    {
        return match ($this) {
            self::Shortcuts => Icon::Zap,
            self::Revenue => Icon::Coins,
            self::Reservations => Icon::Ticket,
            self::Places => Icon::Armchair,
            self::Users => Icon::UserPlus,
            self::Events => Icon::CalendarDays,
            self::Articles => Icon::Newspaper,
            self::Subscribers => Icon::AtSign,
            self::ReservationChart, self::UserChart, self::SubscriberChart => Icon::ChartColumn,
            self::Todo => Icon::ListChecks,
            self::OpenReports => Icon::Siren,
            self::TopEvents => Icon::Trophy,
            self::TopCities => Icon::MapPin,
            self::ReservationStatuses => Icon::ChartBar,
            self::RecentEvents => Icon::CalendarPlus,
            self::RecentUsers => Icon::Users,
            self::RecentArticles => Icon::FileText,
            self::RecentNewsletters => Icon::Mails,
            self::TranslationProgress => Icon::Languages,
            self::RecentErrors => Icon::ScrollText,
            self::RecentActivity => Icon::History,
        };
    }

    private function isEssential(): bool
    {
        return in_array($this, [
            self::Shortcuts, self::Revenue, self::Reservations, self::Places, self::Users, self::Events,
            self::ReservationChart, self::UserChart, self::Todo, self::TopEvents, self::TopCities,
            self::ReservationStatuses, self::RecentEvents, self::RecentUsers,
        ], true);
    }
}
