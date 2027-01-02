<?php

declare(strict_types=1);

namespace App\Establishment;

use App\Entity\Establishment;
use App\Entity\EstablishmentAmenity;
use App\Entity\EstablishmentHour;
use App\Entity\EstablishmentPhoto;
use App\Entity\EstablishmentPrice;
use App\Entity\EstablishmentType;
use App\Entity\Locality;
use App\Entity\User;
use App\Establishment\Enum\EstablishmentRole;
use App\Establishment\Enum\EstablishmentStatus;
use App\Helper\MoneyHelper;
use App\Membership\MembershipPlans;
use App\Notification\NotificationManager;
use App\Repository\CityRepository;
use App\Repository\EstablishmentAmenityRepository;
use App\Repository\EstablishmentRepository;
use App\Repository\EstablishmentTypeRepository;
use App\Repository\LocalityRepository;
use App\Service\ImageStorage;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Website\WebsiteContext;
use DateTimeImmutable;
use NeoPHP\Component\Http\Request\UploadedFile;
use NeoPHP\Component\Routing\RoutingManagerInterface;
use NeoPHP\Component\Upload\Exception\UploadException;
use NeoPHP\Component\Upload\UploadManagerInterface;
use NeoPHP\Component\Validator\Constraint\File;
use NeoPHP\Package\Image\Exception\ImageException;
use NeoPHP\Package\Image\ImageManagerInterface;

class EstablishmentManager
{
    public const MAX_PHOTOS = 24;

    private const LOGO_DIRECTORY = 'uploads/establishments/logos';

    private const LOGO_SIZE = 400;

    private const COVER_DIRECTORY = 'uploads/establishments/covers';

    private const COVER_WIDTH = 1800;

    private const COVER_HEIGHT = 640;

    private const PHOTO_DIRECTORY = 'establishments';

    private const PHOTO_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const DEFAULT_DECIMALS = 2;

    private const LA_POSTE_SIREN = '356000000';

    public function __construct(
        private EstablishmentRepository $establishments,
        private MembershipPlans $plans,
        private EstablishmentTypeRepository $types,
        private EstablishmentAmenityRepository $amenities,
        private CityRepository $cities,
        private LocalityRepository $localities,
        private EstablishmentProofStorage $proofs,
        private ImageStorage $images,
        private UploadManagerInterface $uploads,
        private ImageManagerInterface $optimizer,
        private NotificationManager $notifications,
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
    ) {
    }

    public function forOwner(User $owner): array
    {
        return $this->establishments->findForOwner($owner);
    }

    public function get(int $id, User $owner): Establishment
    {
        return $this->establishments->findOneForOwner($id, $owner)
            ?? throw new NotFoundException('establishment.not_found');
    }

    public function find(int $id): Establishment
    {
        return $this->establishments->find($id)
            ?? throw new NotFoundException('establishment.not_found');
    }

    public function findVisible(string $slug, ?User $viewer, bool $moderator): Establishment
    {
        $establishment = $this->establishments->findOneBy(['slug' => $slug])
            ?? throw new NotFoundException('establishment.not_found');

        if (!$establishment->isApproved() && !$moderator && !$establishment->isOwnedBy($viewer)) {
            throw new NotFoundException('establishment.not_found');
        }

        return $establishment;
    }

    public function canCreate(User $owner): bool
    {
        $limit = $this->limit($owner);

        return $limit === null || $this->establishments->countForOwner($owner) < $limit;
    }

    public function limit(User $owner): ?int
    {
        return $this->plans->current($owner)->getPageLimit();
    }

    public function locality(mixed $id): ?Locality
    {
        $locality = is_numeric($id) ? $this->localities->find((int) $id) : null;

        return $locality !== null && $this->website->findCountry($locality->getCountryCode()) !== null ? $locality : null;
    }

    public function currentLocality(Establishment $establishment): ?Locality
    {
        if ($establishment->getCity() === null) {
            return null;
        }

        return $this->localities->findNearest(
            $establishment->getCountryCode(),
            $establishment->getCityName(),
            $establishment->getCity()->getArea(),
            $establishment->getPostalCode(),
        );
    }

    public function normalizeSiret(string $value): string
    {
        return (string) preg_replace('/\D/', '', $value);
    }

    public function validateLegal(array $data, ?Establishment $except = null): array
    {
        $siret = $this->normalizeSiret((string) ($data['siret'] ?? ''));

        if (!$this->isSiretValid($siret)) {
            return ['siret' => 'establishment.siret.checksum'];
        }

        if ($this->establishments->isSiretTaken($siret, $except)) {
            return ['siret' => 'establishment.siret.taken'];
        }

        return [];
    }

    public function validateLocation(array $data): array
    {
        return $this->locality($data['locality'] ?? null) === null ? ['locality' => 'establishment.city.invalid'] : [];
    }

    public function request(User $owner, array $data, UploadedFile $proof): Establishment
    {
        if (!$this->canCreate($owner)) {
            throw new BadRequestException('establishment.limit', ['max' => $this->limit($owner)]);
        }

        $establishment = (new Establishment())
            ->setOwner($owner)
            ->setStatus(EstablishmentStatus::Pending)
            ->setName(trim($data['name']))
            ->setType($this->type($data['type']))
            ->setCurrency($this->website->currency()?->getCode() ?? Establishment::DEFAULT_CURRENCY)
            ->setSubmittedAt(new DateTimeImmutable());

        $this->applyLocation($establishment, $data);
        $this->applyLegal($establishment, $data, $proof);
        $this->establishments->save($establishment, true);

        return $establishment;
    }

    public function resubmit(Establishment $establishment, array $data, UploadedFile $proof): void
    {
        if ($establishment->isApproved() || $establishment->isSuspended()) {
            throw new BadRequestException('establishment.resubmit_forbidden');
        }

        $this->applyLegal($establishment, $data, $proof);
        $establishment
            ->setStatus(EstablishmentStatus::Pending)
            ->setReviewNote(null)
            ->setSubmittedAt(new DateTimeImmutable());
        $this->establishments->save($establishment, true);
    }

    public function selectedAmenities(Establishment $establishment): array
    {
        return $this->amenities->findSelected($establishment);
    }

    public function amenityChoices(Establishment $establishment): array
    {
        $amenities = $this->amenities->findEnabled();

        foreach ($this->selectedAmenities($establishment) as $current) {
            if (!in_array($current, $amenities, true)) {
                $amenities[] = $current;
            }
        }

        $choices = [];

        foreach ($amenities as $amenity) {
            $choices[$amenity->getName()] = (string) $amenity->getId();
        }

        return $choices;
    }

    public function amenityIcons(): array
    {
        $icons = [];

        foreach ($this->amenities->findAllForAdmin() as $amenity) {
            $icons[(string) $amenity->getId()] = $amenity->getIcon();
        }

        return $icons;
    }

    public function presentation(Establishment $establishment): array
    {
        return [
            'name' => $establishment->getName(),
            'type' => (string) $establishment->getType()?->getId(),
            'tagline' => $establishment->getTagline(),
            'description' => $establishment->getDescription(),
            'amenities' => array_map(static fn (EstablishmentAmenity $amenity): string => (string) $amenity->getId(), $this->selectedAmenities($establishment)),
            'capacity' => $establishment->getCapacity(),
            'priceLevel' => $establishment->getPriceLevel() === null ? null : (string) $establishment->getPriceLevel(),
        ];
    }

    public function updatePresentation(Establishment $establishment, array $data, ?UploadedFile $logo, ?UploadedFile $cover): bool
    {
        $name = trim($data['name']);
        $renamed = $establishment->isApproved() && $name !== $establishment->getName();
        $replaced = [];

        $establishment
            ->setName($name)
            ->setType($this->type($data['type']))
            ->setTagline($this->text($data['tagline'] ?? null))
            ->setDescription($this->text($data['description'] ?? null))
            ->setAmenities($this->resolveAmenities($data['amenities'] ?? []))
            ->setCapacity(($data['capacity'] ?? null) === null ? null : (int) $data['capacity'])
            ->setPriceLevel(in_array((int) ($data['priceLevel'] ?? 0), [1, 2, 3, 4], true) ? (int) $data['priceLevel'] : null);

        if ($logo !== null || ($data['removeLogo'] ?? false)) {
            $replaced[self::LOGO_DIRECTORY] = $establishment->getLogoPath();
            $establishment->setLogoPath($logo === null ? null : $this->images->storeCropped($logo, self::LOGO_DIRECTORY, self::LOGO_SIZE, self::LOGO_SIZE));
        }

        if ($cover !== null || ($data['removeCover'] ?? false)) {
            $replaced[self::COVER_DIRECTORY] = $establishment->getCoverPath();
            $establishment->setCoverPath($cover === null ? null : $this->images->storeCropped($cover, self::COVER_DIRECTORY, self::COVER_WIDTH, self::COVER_HEIGHT));
        }

        if ($renamed) {
            $establishment
                ->setStatus(EstablishmentStatus::Pending)
                ->setSubmittedAt(new DateTimeImmutable());
        }

        $this->establishments->save($establishment, true);

        foreach ($replaced as $directory => $path) {
            $this->images->remove($path, $directory);
        }

        return $renamed;
    }

    public function contact(Establishment $establishment): array
    {
        return [
            'locality' => $this->currentLocality($establishment)?->getId(),
            'postalCode' => $establishment->getPostalCode(),
            'address' => $establishment->getAddress(),
            'phone' => $establishment->getPhone(),
            'email' => $establishment->getEmail(),
            'website' => $establishment->getWebsite(),
            'instagram' => $establishment->getInstagram(),
            'facebook' => $establishment->getFacebook(),
        ];
    }

    public function updateContact(Establishment $establishment, array $data): void
    {
        $this->applyLocation($establishment, $data);
        $establishment
            ->setPhone($this->text($data['phone'] ?? null))
            ->setEmail($this->text($data['email'] ?? null))
            ->setWebsite($this->text($data['website'] ?? null))
            ->setInstagram($this->text($data['instagram'] ?? null))
            ->setFacebook($this->text($data['facebook'] ?? null));
        $this->establishments->save($establishment, true);
    }

    public function hours(Establishment $establishment): array
    {
        $rows = [];

        foreach ($establishment->getHours() as $hour) {
            $rows[$hour->getId()] = [
                'day' => (string) $hour->getDay(),
                'opensAt' => $hour->getOpensAt(),
                'closesAt' => $hour->getClosesAt(),
            ];
        }

        return ['hours' => $rows, 'hoursNote' => $establishment->getHoursNote()];
    }

    public function validateHours(array $data): array
    {
        foreach ((array) ($data['hours'] ?? []) as $row) {
            if (($row['opensAt'] ?? null) !== null && ($row['opensAt'] ?? null) === ($row['closesAt'] ?? null)) {
                return ['hours' => 'establishment.hours.same_time'];
            }
        }

        return [];
    }

    public function updateHours(Establishment $establishment, array $data): void
    {
        $rows = array_values((array) ($data['hours'] ?? []));
        usort($rows, static fn (array $a, array $b): int => [(int) $a['day'], $a['opensAt']] <=> [(int) $b['day'], $b['opensAt']]);

        foreach (iterator_to_array($establishment->getHours()) as $hour) {
            $establishment->removeHour($hour);
        }

        foreach ($rows as $position => $row) {
            $establishment->addHour(
                (new EstablishmentHour())
                    ->setDay(max(1, min(7, (int) $row['day'])))
                    ->setOpensAt($row['opensAt'])
                    ->setClosesAt($row['closesAt'])
                    ->setPosition($position)
            );
        }

        $establishment->setHoursNote($this->text($data['hoursNote'] ?? null));
        $this->establishments->save($establishment, true);
    }

    public function prices(Establishment $establishment): array
    {
        $decimals = $this->decimals($establishment);
        $rows = [];

        foreach ($establishment->getPrices() as $price) {
            $rows[$price->getId()] = [
                'section' => $price->getSection(),
                'name' => $price->getName(),
                'description' => $price->getDescription(),
                'price' => (float) MoneyHelper::fromMinor($price->getPrice(), $decimals),
            ];
        }

        return ['prices' => $rows];
    }

    public function updatePrices(Establishment $establishment, array $data): void
    {
        $decimals = $this->decimals($establishment);

        foreach (iterator_to_array($establishment->getPrices()) as $price) {
            $establishment->removePrice($price);
        }

        $position = 0;

        foreach ((array) ($data['prices'] ?? []) as $row) {
            $establishment->addPrice(
                (new EstablishmentPrice())
                    ->setSection($this->text($row['section'] ?? null))
                    ->setName(trim((string) $row['name']))
                    ->setDescription($this->text($row['description'] ?? null))
                    ->setPrice(MoneyHelper::toMinor($row['price'], $decimals))
                    ->setPosition($position++)
            );
        }

        $this->establishments->save($establishment, true);
    }

    public function menu(Establishment $establishment): array
    {
        $sections = [];

        foreach ($establishment->getPrices() as $price) {
            $sections[$price->getSection() ?? ''][] = $price;
        }

        return $sections;
    }

    public function addPhotos(Establishment $establishment, array $files): int
    {
        $files = array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile));
        $count = $establishment->getPhotos()->count();

        if ($count + count($files) > self::MAX_PHOTOS) {
            throw new BadRequestException('establishment.photos_limit', ['max' => self::MAX_PHOTOS]);
        }

        foreach ($files as $file) {
            $establishment->addPhoto((new EstablishmentPhoto())->setPath($this->storePhoto($establishment, $file))->setPosition($count++));
        }

        $this->establishments->save($establishment, true);

        return count($files);
    }

    public function removePhoto(Establishment $establishment, int $id): void
    {
        foreach ($establishment->getPhotos() as $photo) {
            if ($photo->getId() === $id) {
                $establishment->removePhoto($photo);
                $this->establishments->save($establishment, true);
                $this->deletePhotoFile($photo->getPath());

                return;
            }
        }

        throw new NotFoundException('establishment.photo_not_found');
    }

    public function movePhoto(Establishment $establishment, int $id, int $direction): void
    {
        $photos = array_values(iterator_to_array($establishment->getPhotos()));

        foreach ($photos as $index => $photo) {
            if ($photo->getId() !== $id) {
                continue;
            }

            $target = $index + ($direction < 0 ? -1 : 1);

            if (isset($photos[$target])) {
                [$photos[$index], $photos[$target]] = [$photos[$target], $photos[$index]];

                foreach ($photos as $position => $item) {
                    $item->setPosition($position);
                }

                $this->establishments->save($establishment, true);
            }

            return;
        }

        throw new NotFoundException('establishment.photo_not_found');
    }

    public function delete(Establishment $establishment): void
    {
        $files = [
            [$establishment->getLogoPath(), self::LOGO_DIRECTORY],
            [$establishment->getCoverPath(), self::COVER_DIRECTORY],
        ];
        $photos = array_map(static fn (EstablishmentPhoto $photo): string => $photo->getPath(), iterator_to_array($establishment->getPhotos()));
        $proof = $establishment->getProofPath();

        $this->establishments->delete($establishment);
        $this->establishments->getOrm()->flush();

        foreach ($files as [$path, $directory]) {
            $this->images->remove($path, $directory);
        }

        foreach ($photos as $path) {
            $this->deletePhotoFile($path);
        }

        $this->proofs->remove($proof);
    }

    public function approve(Establishment $establishment, User $reviewer): void
    {
        $establishment->setReview(EstablishmentStatus::Approved, $reviewer, null);
        $this->establishments->save($establishment, true);
        $this->notifications->establishmentReviewed($establishment, 'establishment_approved', $this->routing->generate('establishment_show', ['slug' => $establishment->getSlug()], true));
    }

    public function reject(Establishment $establishment, User $reviewer, string $note): void
    {
        $this->decide($establishment, $reviewer, $note, EstablishmentStatus::Rejected, 'establishment_rejected');
    }

    public function suspend(Establishment $establishment, User $reviewer, string $note): void
    {
        $this->decide($establishment, $reviewer, $note, EstablishmentStatus::Suspended, 'establishment_suspended');
    }

    public function proofPath(Establishment $establishment): string
    {
        return $this->proofs->path($establishment->getProofPath())
            ?? throw new NotFoundException('establishment.proof_missing');
    }

    private function decide(Establishment $establishment, User $reviewer, string $note, EstablishmentStatus $status, string $notification): void
    {
        $note = trim($note);

        if ($note === '') {
            throw new BadRequestException('establishment.note_required');
        }

        $establishment->setReview($status, $reviewer, mb_substr($note, 0, 1000));
        $this->establishments->save($establishment, true);
        $this->notifications->establishmentReviewed($establishment, $notification, $this->routing->generate('settings_establishment_edit', ['id' => $establishment->getId(), 'tab' => 'legal'], true), $establishment->getReviewNote());
    }

    private function applyLocation(Establishment $establishment, array $data): void
    {
        $locality = $this->locality($data['locality'] ?? null)
            ?? throw new NotFoundException('city.not_found');

        $position = $this->localities->findNearest(
            $locality->getCountryCode(),
            $locality->getName(),
            $locality->getArea(),
            $data['postalCode'],
        ) ?? $locality;

        $establishment
            ->setAddress(trim($data['address']))
            ->setPostalCode(trim($data['postalCode']))
            ->setCity($this->cities->findOrCreate($locality))
            ->setRegion($locality->getArea())
            ->setCoordinates($position->getLatitude(), $position->getLongitude());
    }

    private function applyLegal(Establishment $establishment, array $data, UploadedFile $proof): void
    {
        $siret = $this->normalizeSiret((string) $data['siret']);

        if (!$this->isSiretValid($siret)) {
            throw new BadRequestException('establishment.siret_invalid');
        }

        [$name, $original] = $this->proofs->store($proof);
        $previous = $establishment->getProofPath();

        $establishment
            ->setLegalName(trim($data['legalName']))
            ->setSiret($siret)
            ->setVatNumber(($vat = $this->text($data['vatNumber'] ?? null)) === null ? null : strtoupper((string) preg_replace('/\s/', '', $vat)))
            ->setRequesterRole(EstablishmentRole::from($data['requesterRole']))
            ->setProofPath($name)
            ->setProofName($original);

        if ($previous !== null && $previous !== $name) {
            $this->proofs->remove($previous);
        }
    }

    public function isSiretValid(string $siret): bool
    {
        if (!preg_match('/^\d{14}$/', $siret)) {
            return false;
        }

        if (str_starts_with($siret, self::LA_POSTE_SIREN)) {
            return array_sum(str_split($siret)) % 5 === 0;
        }

        $sum = 0;

        foreach (str_split($siret) as $index => $digit) {
            $value = (int) $digit * ($index % 2 === 0 ? 2 : 1);
            $sum += $value > 9 ? $value - 9 : $value;
        }

        return $sum % 10 === 0;
    }

    private function storePhoto(Establishment $establishment, UploadedFile $file): string
    {
        try {
            $path = $this->uploads->store($file, self::PHOTO_DIRECTORY . '/' . $establishment->getId(), [
                'max_size' => File::parseSize('8M'),
                'mime_types' => self::PHOTO_TYPES,
            ]);
        } catch (UploadException $exception) {
            throw new BadRequestException('establishment.photo_invalid', ['name' => $file->getClientOriginalName()], $exception);
        }

        try {
            return $this->optimizer->optimize($path);
        } catch (ImageException $exception) {
            $this->uploads->delete($path);

            throw new BadRequestException('establishment.photo_invalid', ['name' => $file->getClientOriginalName()], $exception);
        }
    }

    private function deletePhotoFile(string $path): void
    {
        $this->optimizer->forget($this->uploads->path($path));

        try {
            $this->uploads->delete($path);
        } catch (UploadException) {
        }
    }

    private function decimals(Establishment $establishment): int
    {
        return $this->website->findCurrency($establishment->getCurrency())?->getDecimals() ?? self::DEFAULT_DECIMALS;
    }

    private function resolveAmenities(mixed $ids): array
    {
        $amenities = [];

        foreach (array_unique(array_map('intval', (array) $ids)) as $id) {
            $amenity = $this->amenities->find($id);

            if ($amenity !== null) {
                $amenities[] = $amenity;
            }
        }

        return $amenities;
    }

    private function type(mixed $id): EstablishmentType
    {
        return $this->types->find((int) $id) ?? throw new NotFoundException('establishment_type.not_found');
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
