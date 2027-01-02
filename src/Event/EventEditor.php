<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\Establishment;
use App\Entity\Event;
use App\Entity\EventOption;
use App\Entity\EventTicket;
use App\Entity\Locality;
use App\Entity\ProviderCategory;
use App\Entity\User;
use App\Event\Enum\EventAccess;
use App\Event\Enum\EventFrequency;
use App\Event\Enum\EventPayment;
use App\Event\Enum\EventStatus;
use App\Event\Series\EventRecurrence;
use App\Form\Event\EventInfoForm;
use App\Form\Event\EventLocationForm;
use App\Form\Event\EventOptionsForm;
use App\Form\Event\EventTicketsForm;
use App\Helper\MoneyHelper;
use App\Helper\StringHelper;
use App\Membership\EventQuota;
use App\Repository\CategoryRepository;
use App\Repository\CityRepository;
use App\Repository\EstablishmentRepository;
use App\Repository\EventReservationRepository;
use App\Repository\LocalityRepository;
use App\Repository\ProviderCategoryRepository;
use App\Service\FormatContext;
use App\Shared\Exception\NotFoundException;
use App\Wallet\TikoConverter;
use App\Wallet\TikoFormatter;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use DateTimeInterface;
use NeoPHP\Component\Container\Attribute\Autowire;
use NeoPHP\Component\Http\Request\UploadedFile;

class EventEditor
{
    public const STEP_INFO = 1;

    public const STEP_TICKETS = 2;

    public const STEP_LOCATION = 3;

    public const STEP_OPTIONS = 4;

    public const STEPS = [
        self::STEP_INFO => EventInfoForm::class,
        self::STEP_TICKETS => EventTicketsForm::class,
        self::STEP_LOCATION => EventLocationForm::class,
        self::STEP_OPTIONS => EventOptionsForm::class,
    ];

    private const COVER_DIRECTORY = 'uploads/events';

    private const DEFAULT_DECIMALS = 2;

    public function __construct(
        private CategoryRepository $categories,
        private EstablishmentRepository $establishments,
        private CityRepository $cities,
        private LocalityRepository $localities,
        private EventReservationRepository $reservations,
        private ProviderCategoryRepository $providerCategories,
        private WebsiteContext $website,
        private FormatContext $format,
        private TikoConverter $tikos,
        private EventRecurrence $recurrence,
        private EventQuota $quota,
        #[Autowire(param: 'kernel.public_path')]
        private string $publicPath,
    ) {
    }

    public function data(Event $event, int $step): array
    {
        return match ($step) {
            self::STEP_INFO => [
                'title' => $event->getTitle(),
                'category' => $event->getCategory()?->getId(),
                'description' => $event->getDescription(),
                'startsAt' => $this->format->toDisplay($event->getStartsAt()),
                'endsAt' => $this->format->toDisplay($event->getEndsAt()),
                'access' => $event->getAccess()->value,
                'establishment' => $event->getEstablishment()?->getId() === null ? null : (string) $event->getEstablishment()->getId(),
            ],
            self::STEP_TICKETS => [
                'unlimited' => $event->isUnlimited(),
                'capacity' => $event->getCapacity(),
                'tickets' => $this->ticketRows($event),
                'maxPerReservation' => $event->getMaxPerReservation(),
                'minimumAge' => $event->getMinimumAge(),
                'currency' => $event->getCurrency(),
                'payment' => $event->getPayment()->value,
            ],
            self::STEP_LOCATION => [
                'venue' => $event->getVenueName(),
                'locality' => $this->currentLocality($event)?->getId(),
                'postalCode' => $event->getPostalCode(),
                'address' => $event->getAddress(),
                'addressVisible' => $event->isAddressVisible(),
            ],
            self::STEP_OPTIONS => [
                'options' => $this->optionRows($event),
                'needs' => array_map(static fn (ProviderCategory $category): string => (string) $category->getId(), $event->getNeedList()),
                'memories' => $event->hasMemories(),
                'status' => $event->getStatus()->value,
            ],
        };
    }

    public function validate(int $step, array $data, ?Event $event = null, ?User $organizer = null): array
    {
        return match ($step) {
            self::STEP_INFO => $this->validateInfo($data, $event),
            self::STEP_TICKETS => $this->validateTickets($data, $event),
            self::STEP_LOCATION => $this->locality($data['locality'] ?? null) === null ? ['locality' => 'event_create.city.invalid'] : [],
            self::STEP_OPTIONS => $this->validateOptions($data, $event, $event?->getOrganizer() ?? $organizer),
        };
    }

    public function apply(Event $event, int $step, array $data): void
    {
        match ($step) {
            self::STEP_INFO => $this->applyInfo($event, $data),
            self::STEP_TICKETS => $this->applyTickets($event, $data),
            self::STEP_LOCATION => $this->applyLocation($event, $data),
            self::STEP_OPTIONS => $this->applyOptions($event, $data),
        };
    }

    public function locality(mixed $id): ?Locality
    {
        $locality = is_numeric($id) ? $this->localities->find((int) $id) : null;

        return $locality !== null && $this->website->findCountry($locality->getCountryCode()) !== null ? $locality : null;
    }

    public function storeCover(UploadedFile $file): string
    {
        $name = StringHelper::token() . '.' . ($file->guessExtension() ?? 'jpg');
        $file->move($this->publicPath . '/' . self::COVER_DIRECTORY, $name);

        return '/' . self::COVER_DIRECTORY . '/' . $name;
    }

    public function copyCover(?string $path): ?string
    {
        if ($path === null || !str_starts_with($path, '/' . self::COVER_DIRECTORY . '/')) {
            return null;
        }

        $directory = $this->publicPath . '/' . self::COVER_DIRECTORY . '/';
        $name = StringHelper::token() . '.' . pathinfo($path, PATHINFO_EXTENSION);

        return is_file($directory . basename($path)) && copy($directory . basename($path), $directory . $name)
            ? '/' . self::COVER_DIRECTORY . '/' . $name
            : null;
    }

    public function removeCover(?string $path): void
    {
        if ($path === null || !str_starts_with($path, '/' . self::COVER_DIRECTORY . '/')) {
            return;
        }

        $file = $this->publicPath . '/' . self::COVER_DIRECTORY . '/' . basename($path);

        if (is_file($file)) {
            unlink($file);
        }
    }

    public function establishment(mixed $id, ?User $organizer): ?Establishment
    {
        if (!is_numeric($id) || $organizer === null) {
            return null;
        }

        $establishment = $this->establishments->find((int) $id);

        return $establishment !== null && $establishment->isApproved() && $establishment->isOwnedBy($organizer) ? $establishment : null;
    }

    public function hostLocation(Establishment $establishment): array
    {
        return [
            'venue' => $establishment->getName(),
            'locality' => $this->localities->findNearest(
                $establishment->getCountryCode(),
                $establishment->getCityName(),
                $establishment->getCity()?->getArea(),
                $establishment->getPostalCode(),
            )?->getId(),
            'postalCode' => $establishment->getPostalCode(),
            'address' => $establishment->getAddress(),
            'addressVisible' => true,
        ];
    }

    private function applyInfo(Event $event, array $data): void
    {
        $previous = $event->getEstablishment();
        $host = $this->establishment($data['establishment'] ?? null, $event->getOrganizer());
        $event->setEstablishment($host ?? (($data['establishment'] ?? null) !== null && $previous?->getId() === (int) $data['establishment'] ? $previous : null));

        if ($host !== null && $host !== $previous && $event->getId() !== null && ($location = $this->hostLocation($host))['locality'] !== null) {
            $this->applyLocation($event, $location);
        }

        $category = $this->categories->find((int) $data['category'])
            ?? throw new NotFoundException('category.not_found');

        $event
            ->setCategory($category)
            ->setTitle($data['title'])
            ->setDescription($data['description'])
            ->setStartsAt($this->format->toStorage($data['startsAt']))
            ->setEndsAt($this->format->toStorage($data['endsAt']))
            ->setAccess(EventAccess::from($data['access']));

        if (isset($data['cover'])) {
            $event->setCoverPath($data['cover']);
        }
    }

    private function applyTickets(Event $event, array $data): void
    {
        $payment = $this->payment($data);
        $this->changeCurrency($event, $payment === EventPayment::Tiko ? TikoFormatter::VALUE_CURRENCY : ($data['currency'] ?? null));

        $event
            ->setPayment($payment)
            ->setCapacity($data['unlimited'] ? null : (int) $data['capacity'])
            ->setMaxPerReservation((int) $data['maxPerReservation'])
            ->setMinimumAge(($data['minimumAge'] ?? null) === null ? null : (int) $data['minimumAge']);

        $rows = (array) $data['tickets'];
        $tickets = [];

        foreach (iterator_to_array($event->getTickets()) as $ticket) {
            if ($ticket->getId() !== null && isset($rows[$ticket->getId()])) {
                $tickets[$ticket->getId()] = $ticket;
            } else {
                $event->removeTicket($ticket);
            }
        }

        $decimals = $this->decimals($event);
        $position = 0;

        foreach ($rows as $key => $row) {
            $event->addTicket(
                ($tickets[$key] ?? new EventTicket())
                    ->setName($row['name'])
                    ->setDescription($row['description'] ?? null)
                    ->setPrice(MoneyHelper::toMinor($row['price'], $decimals))
                    ->setPosition($position++)
            );
        }
    }

    private function changeCurrency(Event $event, ?string $code): void
    {
        $currency = $code === null ? null : $this->website->findCurrency($code);

        if ($code === null || $code === $event->getCurrency() || ($currency === null && $code !== TikoFormatter::VALUE_CURRENCY)) {
            return;
        }

        $previous = $this->decimals($event);
        $event->setCurrency($code);

        foreach ($event->getOptions() as $option) {
            $option->setPrice(MoneyHelper::toMinor(MoneyHelper::fromMinor($option->getPrice(), $previous), $this->decimals($event)));
        }
    }

    private function applyLocation(Event $event, array $data): void
    {
        $locality = $this->locality($data['locality'])
            ?? throw new NotFoundException('city.not_found');

        $position = $this->localities->findNearest(
            $locality->getCountryCode(),
            $locality->getName(),
            $locality->getArea(),
            $data['postalCode']
        ) ?? $locality;

        $event
            ->setVenueName($data['venue'] ?? null)
            ->setAddress($data['address'])
            ->setAddressVisible((bool) ($data['addressVisible'] ?? true))
            ->setPostalCode($data['postalCode'])
            ->setCity($this->cities->findOrCreate($locality))
            ->setRegion($locality->getArea())
            ->setCoordinates($position->getLatitude(), $position->getLongitude());
    }

    private function applyOptions(Event $event, array $data): void
    {
        $event
            ->setStatus(EventStatus::from($data['status']))
            ->setMemoriesEnabled((bool) ($data['memories'] ?? false))
            ->setNeeds($this->needs($data['needs'] ?? []));

        $rows = (array) ($data['options'] ?? []);
        $options = [];

        foreach (iterator_to_array($event->getOptions()) as $option) {
            if ($option->getId() !== null && isset($rows[$option->getId()])) {
                $options[$option->getId()] = $option;
            } else {
                $event->removeOption($option);
            }
        }

        $decimals = $this->decimals($event);
        $position = 0;

        foreach ($rows as $key => $row) {
            $event->addOption(
                ($options[$key] ?? new EventOption())
                    ->setName($row['name'])
                    ->setIcon((string) ($row['icon'] ?? ''))
                    ->setDescription($row['description'] ?? null)
                    ->setPrice(MoneyHelper::toMinor($row['price'], $decimals))
                    ->setPerParticipant((bool) ($row['perPerson'] ?? false))
                    ->setMaxQuantity((int) (($row['max'] ?? null) ?: 1))
                    ->setPosition($position++)
            );
        }
    }

    private function payment(array $data): EventPayment
    {
        return EventPayment::tryFrom((string) ($data['payment'] ?? '')) ?? EventPayment::OnSite;
    }

    private function needs(mixed $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', (array) $ids)));

        return $ids === [] ? [] : $this->providerCategories->findBy(['id' => $ids]);
    }

    private function validateInfo(array $data, ?Event $event): array
    {
        $errors = [];
        $startsAt = $data['startsAt'] ?? null;
        $endsAt = $data['endsAt'] ?? null;

        if ($startsAt instanceof DateTimeInterface) {
            $stored = $this->format->toStorage($startsAt);

            if ($stored < new DateTimeImmutable() && $stored != $event?->getStartsAt()) {
                $errors['startsAt'] = 'event_create.starts_at.past';
            }
        }

        if ($startsAt instanceof DateTimeInterface && $endsAt instanceof DateTimeInterface && $endsAt <= $startsAt) {
            $errors['endsAt'] = 'event_create.ends_at.before_start';
        }

        $frequency = EventFrequency::tryFrom((string) ($data['repeat'] ?? ''));

        if ($errors === [] && $frequency !== null && $startsAt instanceof DateTimeInterface && $endsAt instanceof DateTimeInterface) {
            $until = $data['repeatUntil'] ?? null;
            $count = $until instanceof DateTimeInterface ? count($this->recurrence->dates($startsAt, $endsAt, $frequency, $until)) : null;

            if ($count === null || $count === 0 || $count > EventRecurrence::MAX_DATES) {
                $errors['repeatUntil'] = 'event_create.repeat_until.' . match ($count) {
                    null => 'blank',
                    0 => 'no_date',
                    default => 'too_many',
                };
            }
        }

        return $errors;
    }

    private function validateTickets(array $data, ?Event $event): array
    {
        $errors = [];
        $capacity = $data['capacity'] ?? null;
        $payment = $this->payment($data);
        $currency = $payment === EventPayment::Tiko ? TikoFormatter::VALUE_CURRENCY : ($data['currency'] ?? null);

        if ($event !== null && $currency !== null && $currency !== $event->getCurrency() && $this->reservations->count(['event' => $event]) > 0) {
            $errors[$payment === EventPayment::Tiko ? 'payment' : 'currency'] = 'event_create.currency.reserved';
        }

        if ($payment === EventPayment::Both && $this->tikos->convert(TikoFormatter::VALUE, $currency ?? $event?->getCurrency() ?? $this->website->currency()?->getCode() ?? Event::DEFAULT_CURRENCY) === null) {
            $errors['payment'] = 'event_create.payment.unavailable';
        }

        if ($data['unlimited']) {
            return $errors;
        }

        if ($capacity === null || $capacity < 1) {
            $errors['capacity'] = 'event_create.capacity.blank';
        } elseif ($event !== null && $capacity < $this->reservations->countHeldPlaces($event)) {
            $errors['capacity'] = 'event_create.capacity.below_reserved';
        } elseif ((int) $data['maxPerReservation'] > $capacity) {
            $errors['maxPerReservation'] = 'event_create.max_per_reservation.above_capacity';
        }

        return $errors;
    }

    private function validateOptions(array $data, ?Event $event, ?User $organizer): array
    {
        if (($data['status'] ?? null) === EventStatus::Published->value && $organizer !== null && !$this->quota->allows($organizer, $event)) {
            return ['status' => 'event_create.status.limit'];
        }

        $hidden = $event !== null
            && ($data['status'] ?? null) === EventStatus::Draft->value
            && $this->reservations->countHeldPlaces($event) > 0;

        return $hidden ? ['status' => 'event_create.status.reserved'] : [];
    }

    private function ticketRows(Event $event): array
    {
        $decimals = $this->decimals($event);
        $rows = [];

        foreach ($event->getTickets() as $ticket) {
            $rows[$ticket->getId()] = [
                'name' => $ticket->getName(),
                'description' => $ticket->getDescription(),
                'price' => (float) MoneyHelper::fromMinor($ticket->getPrice(), $decimals),
            ];
        }

        return $rows;
    }

    private function optionRows(Event $event): array
    {
        $decimals = $this->decimals($event);
        $rows = [];

        foreach ($event->getOptions() as $option) {
            $rows[$option->getId()] = [
                'name' => $option->getName(),
                'icon' => $option->getIcon(),
                'description' => $option->getDescription(),
                'price' => (float) MoneyHelper::fromMinor($option->getPrice(), $decimals),
                'perPerson' => $option->isPerParticipant(),
                'max' => $option->getMaxQuantity(),
            ];
        }

        return $rows;
    }

    private function currentLocality(Event $event): ?Locality
    {
        return $this->localities->findNearest(
            $event->getCountryCode(),
            $event->getCityName(),
            $event->getCity()?->getArea(),
            $event->getPostalCode()
        );
    }

    private function decimals(Event $event): int
    {
        return $this->website->findCurrency($event->getCurrency())?->getDecimals() ?? self::DEFAULT_DECIMALS;
    }
}
