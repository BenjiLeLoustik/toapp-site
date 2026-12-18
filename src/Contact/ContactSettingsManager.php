<?php

declare(strict_types=1);

namespace App\Contact;

use App\Contact\Enum\AutoReplyMode;
use App\Entity\ContactSettings;
use App\Repository\ContactSettingsRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ContactSettingsManager
{
    private const TIME_FORMAT = 'H:i';

    private const REFERENCE_MONDAY = '2024-01-01';

    public function __construct(
        private ContactSettingsRepository $settings,
        private WebsiteContext $website,
        private FormatContext $format,
        private TranslationManagerInterface $translator,
    ) {
    }

    public function get(): ContactSettings
    {
        return $this->settings->current() ?? new ContactSettings();
    }

    public function data(ContactSettings $settings): array
    {
        $data = [
            'email' => $settings->getEmail(),
            'emailVisible' => $settings->isEmailVisible(),
            'repliesAllowed' => $settings->isRepliesAllowed(),
            'emailAsSender' => $settings->isEmailAsSender(),
            'hoursVisible' => $settings->isHoursVisible(),
            'autoReply' => $settings->getAutoReply()->value,
        ];

        foreach (OpeningHours::DAYS as $day) {
            $ranges = $settings->getHours()->ranges($day);
            $data['open' . $day] = $ranges !== [];

            foreach ([0, 1] as $index) {
                [$start, $end] = $ranges[$index] ?? [null, null];
                $data['start' . $day . $index] = $start === null ? null : new DateTimeImmutable($start);
                $data['end' . $day . $index] = $end === null ? null : new DateTimeImmutable($end);
            }
        }

        return $data;
    }

    public function update(ContactSettings $settings, array $data): void
    {
        $hours = $this->readHours($data);
        $mode = AutoReplyMode::from((string) $data['autoReply']);
        $needsHours = (bool) $data['hoursVisible'] || $mode === AutoReplyMode::Closed;

        if ($needsHours && (new OpeningHours($hours))->isEmpty()) {
            throw new BadRequestException('contact.hours_empty');
        }

        if ($data['emailAsSender'] && trim((string) ($data['email'] ?? '')) === '') {
            throw new BadRequestException('contact.sender_without_email');
        }

        $this->settings->save(
            $settings
                ->setEmail($data['email'] ?? null)
                ->setEmailVisible((bool) $data['emailVisible'])
                ->setRepliesAllowed((bool) $data['repliesAllowed'])
                ->setEmailAsSender((bool) $data['emailAsSender'])
                ->setHoursVisible((bool) $data['hoursVisible'])
                ->setHours($hours)
                ->setAutoReply($mode),
            true,
        );
    }

    public function translation(ContactSettings $settings, string $locale): array
    {
        $translation = $settings->getTranslation($locale);

        return [
            'hoursNote' => $translation?->getHoursNote(),
            'replySubject' => $translation?->getReplySubject() ?: $this->defaultText('subject', $locale),
            'replyMessage' => $translation?->getReplyMessage() ?: $this->defaultText('content', $locale),
        ];
    }

    public function saveTranslation(ContactSettings $settings, string $locale, array $data): void
    {
        $settings->getOrCreateTranslation($locale)
            ->setHoursNote($data['hoursNote'] ?? null)
            ->setReplySubject((string) $data['replySubject'])
            ->setReplyMessage((string) $data['replyMessage']);
        $this->settings->save($settings, true);
    }

    public function replyTexts(): array
    {
        $locale = $this->translator->getLocale();
        $translation = $this->get()->translate($locale);

        return [
            'subject' => $translation?->getReplySubject() ?: $this->defaultText('subject', $locale),
            'message' => $translation?->getReplyMessage() ?: $this->defaultText('content', $locale),
        ];
    }

    public function repliesAutomaticallyTo(string $email): bool
    {
        $settings = $this->get();

        if (strcasecmp($email, (string) $settings->getEmail()) === 0) {
            return false;
        }

        return match ($settings->getAutoReply()) {
            AutoReplyMode::Never => false,
            AutoReplyMode::Always => true,
            AutoReplyMode::Closed => !$settings->getHours()->isOpen($this->now()),
        };
    }

    public function schedule(): ?array
    {
        $settings = $this->get();
        $hours = $settings->getHours();

        if (!$settings->isHoursVisible() || $hours->isEmpty()) {
            return null;
        }

        $now = $this->now();
        $closesAt = $hours->closesAt($now);
        $opensAt = $hours->opensAt($now);
        $rows = [];

        foreach ($hours->groups() as $group) {
            $rows[] = [
                'from' => $this->dayName($group['from']),
                'to' => $group['from'] === $group['to'] ? null : $this->dayName($group['to']),
                'today' => (int) $now->format('N') >= $group['from'] && (int) $now->format('N') <= $group['to'],
                'ranges' => array_map(
                    fn (array $range): array => array_map(fn (string $time): string => $this->time($now->modify($time)), $range),
                    $group['ranges'],
                ),
            ];
        }

        return [
            'open' => $closesAt !== null,
            'closesAt' => $closesAt === null ? null : $this->time($closesAt),
            'opensAt' => $opensAt === null ? null : $this->time($opensAt),
            'opensToday' => $opensAt?->format('Y-m-d') === $now->format('Y-m-d'),
            'opensDay' => $opensAt === null ? null : $this->dayName((int) $opensAt->format('N')),
            'rows' => $rows,
            'note' => $settings->translate($this->translator->getLocale())?->getHoursNote(),
        ];
    }

    public function dayName(int $day): string
    {
        return $this->format->format(
            new DateTimeImmutable(self::REFERENCE_MONDAY . ' +' . ($day - 1) . ' days', new DateTimeZone('UTC')),
            pattern: 'EEEE',
            timezone: 'UTC',
        );
    }

    private function readHours(array $data): array
    {
        $hours = [];

        foreach (OpeningHours::DAYS as $day) {
            if (!($data['open' . $day] ?? false)) {
                continue;
            }

            $ranges = [];

            foreach ([0, 1] as $index) {
                $start = $this->readTime($data['start' . $day . $index] ?? null);
                $end = $this->readTime($data['end' . $day . $index] ?? null);

                if ($start === null && $end === null && $index === 1) {
                    continue;
                }

                $end = $end === '00:00' ? OpeningHours::MIDNIGHT : $end;

                if ($start === null || $end === null || $start >= $end || $start < ($ranges[0][1] ?? '')) {
                    throw new BadRequestException('contact.hours_invalid', ['day' => $this->dayName($day)]);
                }

                $ranges[] = [$start, $end];
            }

            $hours[$day] = $ranges;
        }

        return $hours;
    }

    private function readTime(?DateTimeInterface $time): ?string
    {
        return $time?->format(self::TIME_FORMAT);
    }

    private function time(DateTimeImmutable $time): string
    {
        return $this->format->format($time, 'none', 'short', timezone: $this->website->timezone());
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone($this->website->timezone()));
    }

    private function defaultText(string $key, string $locale): string
    {
        return $this->translator->translate('email.contact.automatic.' . $key, ['site' => '{site}', 'number' => '{number}'], 'messages', $locale);
    }
}
