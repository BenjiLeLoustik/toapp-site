<?php

declare(strict_types=1);

namespace App\Activity;

use App\Access\Enum\AdminPermission;
use App\Activity\Enum\ActivityType;
use App\Entity\EstablishmentReview;
use App\Entity\Event;
use App\Entity\EventOption;
use App\Entity\EventTicket;
use App\Entity\MemoryComment;
use App\Entity\MemoryPost;
use App\Entity\ProviderReview;
use App\Entity\User;
use App\Entity\UserVote;
use App\Event\Enum\EventStatus;
use App\Repository\AdminActivityRepository;
use NeoPHP\Component\Event\Attribute\AsListener;
use NeoPHP\Component\Kernel\Event\ControllerEvent;
use NeoPHP\Component\Kernel\Event\ResponseEvent;
use NeoPHP\Component\Logger\Contract\LoggerInterface;
use NeoPHP\Package\Orm\Contract\TranslationInterface;
use NeoPHP\Package\Orm\Event\PostPersistEvent;
use NeoPHP\Package\Orm\Event\PostRemoveEvent;
use NeoPHP\Package\Orm\Event\PostUpdateEvent;
use NeoPHP\Package\Orm\Event\PreUpdateEvent;
use NeoPHP\Package\Security\Event\LoginSuccessEvent;
use NeoPHP\Package\Security\Event\LogoutEvent;
use NeoPHP\Package\Security\SecurityManagerInterface;
use Throwable;

class ActivityTracker
{
    private ?User $user = null;

    private ?ActivityType $type = null;

    private ?AdminPermission $section = null;

    private ?object $subject = null;

    private ?int $subjectId = null;

    private ?string $subjectName = null;

    private ?string $locale = null;

    private array $changes = [];

    private array $removed = [];

    private array $pending = [];

    private array $created = [];

    private array $updated = [];

    private bool $done = false;

    public function __construct(
        private SecurityManagerInterface $security,
        private AdminActivityRepository $activities,
        private ActivitySubject $subjects,
        private ActivityChanges $changeReader,
        private LoggerInterface $logger,
    ) {
    }

    #[AsListener]
    public function onController(ControllerEvent $event): void
    {
        $this->reset();
        $request = $event->getRequest();
        $user = $this->security->getUser();

        if (!$request->isMethod('POST') || !$user instanceof User || !$user->isAdmin()) {
            return;
        }

        $route = (string) $request->attributes->get('_route');
        $section = AdminPermission::fromRoute($route);
        $type = $section === null ? null : ActivityType::fromAction(substr($route, strlen($section->section())));

        if ($type === null) {
            return;
        }

        $parameters = $event->getParameters();
        $this->user = $user;
        $this->type = $type;
        $this->section = $section;
        $this->locale = isset($parameters['locale']) ? (string) $parameters['locale'] : null;

        if (isset($parameters['id']) && ctype_digit((string) $parameters['id'])) {
            $this->focus($this->subjects->find($section, (int) $parameters['id']));
        }
    }

    #[AsListener]
    public function onUpdating(PreUpdateEvent $event): void
    {
        if ($this->type !== null) {
            $this->pending[spl_object_id($event->getEntity())] = $event->getChangeSet();
        }
    }

    #[AsListener]
    public function onUpdated(PostUpdateEvent $event): void
    {
        if ($this->type !== null) {
            $entity = $event->getEntity();
            $this->updated[] = [$entity, $this->pending[spl_object_id($entity)] ?? []];
            $this->done = true;
        }
    }

    #[AsListener]
    public function onCreated(PostPersistEvent $event): void
    {
        if ($this->type !== null) {
            $this->created[] = $event->getEntity();
            $this->done = true;
        }
    }

    #[AsListener]
    public function onRemoved(PostRemoveEvent $event): void
    {
        if ($this->type !== null) {
            $this->done = true;

            if ($this->subject instanceof Event) {
                $this->noteEventPart($event->getEntity());
            }

            $this->noteRemoved($event->getEntity());
        }
    }

    #[AsListener]
    public function onResponse(ResponseEvent $event): void
    {
        if ($this->done) {
            $this->record();
        }
    }

    #[AsListener]
    public function onLogin(LoginSuccessEvent $event): void
    {
        $this->recordSession($event->getUser(), ActivityType::Login);
    }

    #[AsListener]
    public function onLogout(LogoutEvent $event): void
    {
        $this->recordSession($event->getToken()?->getUser(), ActivityType::Logout);
    }

    public function note(?string $name = null, ?string $locale = null, array $changes = []): void
    {
        $this->subjectName = $name ?? $this->subjectName;
        $this->locale = $locale ?? $this->locale;
        $this->changes = [...$this->changes, ...$changes];
        $this->done = true;
    }

    public function record(): void
    {
        if ($this->type === null || $this->user === null) {
            return;
        }

        $related = [];

        try {
            if ($this->type === ActivityType::Create) {
                $this->focusCreated();
            }

            foreach ($this->created as $entity) {
                $this->noteEventPart($entity);
            }

            foreach ($this->updated as [$entity, $changeSet]) {
                if ($entity === $this->subject || ($entity instanceof TranslationInterface && $entity->getTranslatable() === $this->subject) || in_array($this->section, [AdminPermission::Config, AdminPermission::ContactSettings, AdminPermission::ShopSettings], true)) {
                    $this->changes = [...$this->changes, ...$this->changeReader->fromEntity($entity, $changeSet)];
                } elseif (!$this->noteEventPart($entity)) {
                    $related[] = [$entity, $changeSet];
                }
            }

            if ($this->subject !== null && $this->type !== ActivityType::Delete) {
                $this->subjectName = $this->subjects->describe($this->subject) ?? $this->subjectName;
            }

            $ordered = in_array($this->type, [ActivityType::Reorder, ActivityType::Delete], true);
            $this->activities->add(
                $this->user,
                $this->type,
                $this->section,
                $this->subjectId,
                $this->subjectName,
                $this->locale,
                [...($ordered ? [] : array_values(array_column($this->changes, null, 'field'))), ...$this->removed],
            );

            foreach ($related as [$entity, $changeSet]) {
                $this->recordConsequence($entity, $changeSet);
            }
        } catch (Throwable $exception) {
            $this->logger->error('The admin activity could not be recorded: ' . $exception->getMessage(), ['exception' => $exception]);
        } finally {
            $this->reset();
        }
    }

    private function recordConsequence(object $entity, array $changeSet): void
    {
        if ($entity instanceof User && isset($changeSet['blockedAt']) && $entity->isBlocked()) {
            $this->activities->add($this->user, ActivityType::Block, AdminPermission::Users, $entity->getId(), $this->subjects->describe($entity));
        } elseif ($entity instanceof Event && isset($changeSet['status']) && $entity->getStatus() === EventStatus::Cancelled) {
            $this->activities->add($this->user, ActivityType::Cancel, AdminPermission::Events, $entity->getId(), $this->subjects->describe($entity));
        }
    }

    private function recordSession(mixed $user, ActivityType $type): void
    {
        if (!$user instanceof User || !$user->isAdmin()) {
            return;
        }

        try {
            $this->activities->add($user, $type);
        } catch (Throwable $exception) {
            $this->logger->error('The admin activity could not be recorded: ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }

    private function focus(?object $subject): void
    {
        if ($subject !== null) {
            $this->subject = $subject;
            $this->subjectId = $subject->getId();
            $this->subjectName = $this->subjects->describe($subject);
        }
    }

    private function focusCreated(): void
    {
        $class = $this->subjects->entityClass($this->section);

        foreach ($this->created as $entity) {
            if ($class !== null && $entity instanceof $class) {
                $this->focus($entity);

                return;
            }
        }
    }

    private function noteRemoved(object $entity): void
    {
        $change = match (true) {
            $entity instanceof MemoryPost => $this->changeReader->removed('memoryPost', $entity->getAuthor()?->getFullName(), $entity->getContent()),
            $entity instanceof MemoryComment => $this->changeReader->removed('memoryComment', $entity->getAuthor()?->getFullName(), $entity->getContent()),
            $entity instanceof EstablishmentReview, $entity instanceof ProviderReview => $this->changeReader->removed('review', $entity->getAuthor()?->getFullName() . ' · ' . $entity->getRating() . '/5', $entity->getComment()),
            $entity instanceof UserVote => $this->changeReader->removed('review', $entity->getAuthor()?->getFullName() . ' · ' . $entity->getRating() . '/5', $entity->getComment()),
            default => null,
        };

        if ($change !== null) {
            $this->removed[] = $change;
        }
    }

    private function noteEventPart(object $entity): bool
    {
        $field = match (true) {
            $entity instanceof EventTicket => 'tickets',
            $entity instanceof EventOption => 'options',
            default => null,
        };

        if ($field === null || !$this->subject instanceof Event) {
            return false;
        }

        $this->changes[] = $this->changeReader->valueless($field);

        return true;
    }

    private function reset(): void
    {
        $this->user = $this->type = $this->section = $this->subject = null;
        $this->subjectId = $this->subjectName = $this->locale = null;
        $this->changes = $this->removed = $this->pending = $this->created = $this->updated = [];
        $this->done = false;
    }
}
