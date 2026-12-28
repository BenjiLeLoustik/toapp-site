<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\Event;
use App\Entity\User;
use App\Event\Enum\EventAccess;
use App\Event\Enum\EventFrequency;
use App\Event\Enum\EventPayment;
use App\Event\Enum\EventStatus;
use App\Event\Series\EventSeriesManager;
use App\Profile\FollowManager;
use App\Repository\EventRepository;
use App\Website\WebsiteContext;
use DateTimeInterface;
use NeoPHP\Component\Http\Request\UploadedFile;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Package\Security\SecurityManagerInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EventDraftManager
{
    private const SESSION_KEY = '_event_creation';

    private const DEFAULT_MAX_PER_RESERVATION = 5;

    public function __construct(
        private SessionManagerInterface $session,
        private EventEditor $editor,
        private EventRepository $events,
        private WebsiteContext $website,
        private TranslationManagerInterface $translator,
        private FollowManager $follows,
        private SecurityManagerInterface $security,
        private EventSeriesManager $series,
    ) {
    }

    public function lastStep(): int
    {
        return (int) array_key_last(EventEditor::STEPS);
    }

    public function data(int $step): array
    {
        return $this->draft()[$step] ?? $this->defaults($step);
    }

    public function cover(): ?string
    {
        return $this->draft()[EventEditor::STEP_INFO]['cover'] ?? null;
    }

    public function isReachable(int $step): bool
    {
        return isset(EventEditor::STEPS[$step]) && $step <= $this->firstIncompleteStep();
    }

    public function firstIncompleteStep(): int
    {
        $draft = $this->draft();

        foreach (array_keys(EventEditor::STEPS) as $step) {
            if (!isset($draft[$step]) || ($step === EventEditor::STEP_LOCATION && $this->editor->locality($draft[$step]['locality'] ?? null) === null)) {
                return $step;
            }
        }

        return $this->lastStep();
    }

    public function save(int $step, array $data, ?UploadedFile $cover = null): void
    {
        $draft = $this->draft();

        if ($step === EventEditor::STEP_INFO) {
            $data['cover'] = $cover !== null ? $this->editor->storeCover($cover) : ($draft[$step]['cover'] ?? null);

            if (($data['establishment'] ?? null) !== ($draft[$step]['establishment'] ?? null)) {
                unset($draft[EventEditor::STEP_LOCATION]);
            }
        }

        $draft[$step] = $data;
        $this->session->set(self::SESSION_KEY, $draft);
    }

    public function publish(User $user): Event
    {
        $draft = $this->draft();
        $event = (new Event())
            ->setOrganizer($user)
            ->setCurrency($this->website->currency()?->getCode() ?? Event::DEFAULT_CURRENCY);

        foreach (array_keys(EventEditor::STEPS) as $step) {
            $this->editor->apply($event, $step, $draft[$step]);
        }

        $this->events->save($event, true);
        $this->discard();
        $frequency = EventFrequency::tryFrom((string) ($draft[EventEditor::STEP_INFO]['repeat'] ?? ''));

        if ($frequency !== null && $draft[EventEditor::STEP_INFO]['repeatUntil'] instanceof DateTimeInterface) {
            $this->series->extend($event, $frequency, $draft[EventEditor::STEP_INFO]['repeatUntil']);
        }

        $this->follows->announce($event);

        return $event;
    }

    public function discard(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }

    private function defaults(int $step): array
    {
        return match ($step) {
            EventEditor::STEP_TICKETS => [
                'unlimited' => false,
                'tickets' => [[
                    'name' => $this->translator->translate('event.create.default_ticket'),
                    'description' => null,
                    'price' => 0,
                ]],
                'maxPerReservation' => self::DEFAULT_MAX_PER_RESERVATION,
                'currency' => $this->website->currency()?->getCode(),
                'payment' => EventPayment::OnSite->value,
            ],
            EventEditor::STEP_LOCATION => $this->hostDefaults() ?? [
                'addressVisible' => true,
            ],
            EventEditor::STEP_OPTIONS => [
                'options' => [],
                'memories' => false,
                'status' => EventStatus::Published->value,
            ],
            default => [
                'access' => EventAccess::Public->value,
            ],
        };
    }

    private function hostDefaults(): ?array
    {
        $user = $this->security->getUser();
        $host = $this->editor->establishment($this->draft()[EventEditor::STEP_INFO]['establishment'] ?? null, $user instanceof User ? $user : null);

        return $host === null ? null : $this->editor->hostLocation($host);
    }

    private function draft(): array
    {
        $draft = $this->session->get(self::SESSION_KEY);

        return is_array($draft) ? $draft : [];
    }
}
