<?php

declare(strict_types=1);

namespace App\Event\Series;

use App\Entity\Event;
use App\Entity\EventSeries;
use App\Event\Enum\EventFrequency;
use App\Event\Enum\EventStatus;
use App\Event\EventCanceller;
use App\Event\EventDuplicator;
use App\Event\EventEditor;
use App\Event\EventManager;
use App\Question\PublicQuestionManager;
use App\Repository\EventRepository;
use App\Service\FormatContext;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\RuntimeException;
use DateTimeImmutable;
use DateTimeInterface;
use NeoPHP\Component\Http\Request\UploadedFile;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class EventSeriesManager
{
    public const DISPLAYED_DATES = 12;

    private const PRESETS = [1, 3, 6, 12];

    public function __construct(
        private EntityManagerInterface $entityManager,
        private EventRepository $repository,
        private EventManager $events,
        private EventCanceller $canceller,
        private EventDuplicator $duplicator,
        private EventEditor $editor,
        private EventRecurrence $recurrence,
        private FormatContext $format,
        private PublicQuestionManager $questions,
    ) {
    }

    public function dates(Event $event): array
    {
        return $event->getSeries() === null ? [] : $this->repository->findBySeries($event->getSeries());
    }

    public function otherDates(Event $event): array
    {
        return $event->getSeries() === null ? [] : $this->repository->findOtherDates($event, self::DISPLAYED_DATES);
    }

    public function countFollowing(Event $event): int
    {
        return count($this->following($event));
    }

    public function remaining(Event $event): int
    {
        return max(0, EventRecurrence::MAX_DATES - count($this->following($event)));
    }

    public function plan(Event $event): array
    {
        $dates = $this->dates($event);
        $remaining = $this->remaining($event);
        $last = new DateTimeImmutable();

        foreach ([$event, ...$dates] as $date) {
            $last = max($last, $date->getStartsAt());
        }

        $last = $this->format->toDisplay($last);
        $candidates = [];

        foreach (EventFrequency::cases() as $frequency) {
            $rows = array_slice($this->candidates($event, $frequency, $last->modify('+10 years'), $dates), 0, $remaining + 1);
            $candidates[$frequency->value] = array_map(fn (array $row): array => [
                'date' => $row[0],
                'day' => $this->format->toDisplay($row[0])->format('Y-m-d'),
            ], $rows);
        }

        return [
            'candidates' => $candidates,
            'remaining' => $remaining,
            'presets' => array_map(static fn (int $months): array => [
                'months' => $months,
                'day' => $last->modify(sprintf('+%d months', $months))->format('Y-m-d'),
            ], self::PRESETS),
        ];
    }

    public function extend(Event $event, EventFrequency $frequency, DateTimeInterface $until): int
    {
        if ($event->isCancelled()) {
            throw new BadRequestException('event.cancelled');
        }

        $dates = $this->candidates($event, $frequency, $until, $this->dates($event));

        if ($dates === []) {
            throw new BadRequestException('event.series.no_date');
        }

        if (count($dates) > $this->remaining($event)) {
            throw new BadRequestException('event.series.too_many', ['count' => EventRecurrence::MAX_DATES]);
        }

        $this->entityManager->transactional(function () use ($event, $frequency, $dates): void {
            $series = $event->getSeries() ?? new EventSeries();
            $this->entityManager->persist($series->setFrequency($frequency));
            $this->repository->save($event->setSeries($series), true);
            $this->questions->shareWithSeries($event);
            $status = $event->isPublished() ? EventStatus::Published : EventStatus::Draft;

            foreach ($dates as [$startsAt, $endsAt]) {
                $this->repository->save($this->duplicator->repeat($event, $startsAt, $endsAt, $status), true);
            }
        });

        return count($dates);
    }

    public function update(Event $event, int $step, array $data, ?UploadedFile $cover, bool $following): SeriesUpdate
    {
        $dates = $following ? $this->following($event) : [];
        $result = new SeriesUpdate();
        $before = [
            'startsAt' => $this->format->toDisplay($event->getStartsAt()),
            'endsAt' => $this->format->toDisplay($event->getEndsAt()),
            'tickets' => $this->names($event->getTickets()),
            'options' => $this->names($event->getOptions()),
        ];

        $result->addFailures($this->events->update($event, $step, $data, $cover));

        if ($cover !== null) {
            $data['cover'] = $event->getCoverPath();
        }

        foreach ($dates as $date) {
            $values = $this->adapt($date, $step, $data, $before);

            if ($this->editor->validate($step, $values, $date) !== []) {
                $result->skip($date);

                continue;
            }

            $result->addFailures($this->events->update($date, $step, $values, announce: false));
            $result->updated++;
        }

        return $result;
    }

    public function removeFollowing(Event $event): int
    {
        $failed = [];
        $count = 0;

        foreach ($this->following($event) as $date) {
            if ($this->events->canDelete($date)) {
                $this->events->delete($date);
            } else {
                try {
                    $this->canceller->cancel($date);
                } catch (RuntimeException $exception) {
                    $failed[] = (string) ($exception->getTranslationParameters()['emails'] ?? '');
                }
            }

            $count++;
        }

        if ($failed !== []) {
            throw new RuntimeException('event.cancellation_not_sent', ['emails' => implode(', ', array_unique($failed))]);
        }

        return $count;
    }

    private function candidates(Event $event, EventFrequency $frequency, DateTimeInterface $until, array $dates): array
    {
        $known = array_map(static fn (Event $date): string => $date->getStartsAt()->format('YmdHi'), $dates);

        return array_values(array_filter(
            $this->recurrence->dates(
                $this->format->toDisplay($event->getStartsAt()),
                $this->format->toDisplay($event->getEndsAt()),
                $frequency,
                $until,
            ),
            static fn (array $date): bool => !in_array($date[0]->format('YmdHi'), $known, true),
        ));
    }

    private function following(Event $event): array
    {
        return $event->getSeries() === null ? [] : $this->repository->findFollowing($event);
    }

    private function adapt(Event $date, int $step, array $data, array $before): array
    {
        return match ($step) {
            EventEditor::STEP_INFO => $this->reschedule($date, $data, $before),
            EventEditor::STEP_TICKETS => [...$data, 'tickets' => $this->match((array) $data['tickets'], $before['tickets'], $this->names($date->getTickets()))],
            EventEditor::STEP_OPTIONS => [...$data, 'options' => $this->match((array) ($data['options'] ?? []), $before['options'], $this->names($date->getOptions()))],
            default => $data,
        };
    }

    private function reschedule(Event $date, array $data, array $before): array
    {
        $start = $this->format->toDisplay($date->getStartsAt());
        $end = $this->format->toDisplay($date->getEndsAt());
        $newStart = $this->recurrence->wall($data['startsAt']);
        $newEnd = $this->recurrence->wall($data['endsAt']);
        $oldStart = $this->recurrence->wall($before['startsAt']);

        if ($newStart == $oldStart && $newEnd == $this->recurrence->wall($before['endsAt'])) {
            return [...$data, 'startsAt' => $start, 'endsAt' => $end];
        }

        $days = (int) $oldStart->setTime(0, 0)->diff($newStart->setTime(0, 0))->format('%r%a');
        $moved = $this->recurrence->wall($start)
            ->modify(sprintf('%+d days', $days))
            ->setTime((int) $newStart->format('G'), (int) $newStart->format('i'));

        return [...$data, 'startsAt' => $moved, 'endsAt' => $moved->add($newStart->diff($newEnd))];
    }

    private function match(array $rows, array $source, array $target): array
    {
        $matched = [];

        foreach ($rows as $key => $row) {
            $id = array_search($source[$key] ?? $row['name'], $target, true);

            if ($id === false) {
                $matched['new-' . $key] = $row;

                continue;
            }

            $matched[$id] = $row;
            unset($target[$id]);
        }

        return $matched;
    }

    private function names(iterable $items): array
    {
        $names = [];

        foreach ($items as $item) {
            $names[$item->getId()] = $item->getName();
        }

        return $names;
    }
}
