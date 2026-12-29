<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Access\Enum\AdminPermission;
use App\Activity\ActivityFilter;
use App\Dashboard\Enum\DashboardWidget;
use App\Dashboard\Task\AdminTaskManager;
use App\Entity\User;
use App\Log\Enum\LogLevel;
use App\Log\LogFilter;
use App\Log\LogReader;
use App\Repository\AdminActivityRepository;
use App\Repository\ArticleRepository;
use App\Repository\EventReportRepository;
use App\Repository\EventRepository;
use App\Repository\NewsletterDeliveryRepository;
use App\Repository\NewsletterRepository;
use App\Repository\UserRepository;
use App\Shared\Translation\TranslationProgress;
use App\Statistics\Enum\StatisticsPeriod;
use App\Statistics\MoneyStatistics;
use App\Statistics\SiteStatistics;
use NeoPHP\Package\Security\SecurityManagerInterface;

class DashboardData
{
    private const LIMIT = 5;

    private const RECENT_EVENTS_LIMIT = 4;

    private const RECENT_USERS_LIMIT = 6;

    private const ERROR_SAMPLE = 50;

    private const ERROR_LEVELS = [LogLevel::Emergency, LogLevel::Alert, LogLevel::Critical, LogLevel::Error];

    private const SHORTCUTS = [
        'admin_article_create' => [AdminPermission::Articles, 'article'],
        'admin_newsletter_create' => [AdminPermission::Newsletters, 'newsletter'],
        'admin_user_create' => [AdminPermission::Users, 'user'],
        'admin_maintenance_create' => [AdminPermission::Maintenances, 'maintenance'],
    ];

    public function __construct(
        private SiteStatistics $statistics,
        private MoneyStatistics $money,
        private AdminTaskManager $tasks,
        private EventRepository $events,
        private UserRepository $users,
        private EventReportRepository $reports,
        private ArticleRepository $articles,
        private NewsletterRepository $newsletters,
        private NewsletterDeliveryRepository $deliveries,
        private AdminActivityRepository $activities,
        private TranslationProgress $translations,
        private LogReader $logs,
        private SecurityManagerInterface $security,
    ) {
    }

    public function load(DashboardWidget $widget, StatisticsPeriod $period): array
    {
        if ($widget->figure() !== null) {
            return $this->statistics->figure($widget->figure(), $period);
        }

        return match ($widget) {
            DashboardWidget::Shortcuts => $this->shortcuts(),
            DashboardWidget::Revenue => $this->money->overview($period),
            DashboardWidget::Todo => $this->tasks->overview($this->currentUser()),
            DashboardWidget::OpenReports => $this->reports->findOpen(self::LIMIT),
            DashboardWidget::TopEvents => $this->statistics->topEvents($period),
            DashboardWidget::TopCities => $this->statistics->topCities($period),
            DashboardWidget::ReservationStatuses => $this->statistics->statuses($period),
            DashboardWidget::RecentEvents => $this->events->findBy([], ['id' => 'DESC'], self::RECENT_EVENTS_LIMIT),
            DashboardWidget::RecentUsers => $this->users->findBy([], ['id' => 'DESC'], self::RECENT_USERS_LIMIT),
            DashboardWidget::RecentArticles => $this->articles->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], self::LIMIT),
            DashboardWidget::RecentNewsletters => $this->newsletters(),
            DashboardWidget::TranslationProgress => $this->translations(),
            DashboardWidget::RecentErrors => $this->errors(),
            DashboardWidget::RecentActivity => $this->activities->createSearchQuery(new ActivityFilter())->setMaxResults(self::LIMIT)->getResult(),
        };
    }

    private function errors(): array
    {
        $errors = [];

        foreach ($this->logs->paginate(new LogFilter(levels: self::ERROR_LEVELS), 1, self::ERROR_SAMPLE)->getItems() as $log) {
            $key = $log->getType() . '|' . $log->getSummary();
            $errors[$key] ??= ['log' => $log, 'count' => 0];
            $errors[$key]['count']++;
        }

        return array_slice(array_values($errors), 0, self::LIMIT);
    }

    private function translations(): array
    {
        $languages = array_filter($this->translations->languages(), static fn (array $language): bool => $language['enabled']);

        uasort($languages, static fn (array $a, array $b): int => $a['percent'] <=> $b['percent']);

        return array_slice($languages, 0, self::LIMIT, true);
    }

    private function shortcuts(): array
    {
        $shortcuts = [];

        foreach (self::SHORTCUTS as $route => [$permission, $name]) {
            if ($this->security->isGranted($permission->value)) {
                $shortcuts[] = ['route' => $route, 'name' => $name, 'icon' => $permission->icon()];
            }
        }

        return $shortcuts;
    }

    private function newsletters(): array
    {
        $counts = $this->deliveries->countAllByStatus();

        return array_map(
            static fn (object $newsletter): array => ['newsletter' => $newsletter, 'count' => $counts[$newsletter->getId()] ?? null],
            $this->newsletters->findBy([], ['id' => 'DESC'], self::LIMIT),
        );
    }

    private function currentUser(): ?User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : null;
    }
}
