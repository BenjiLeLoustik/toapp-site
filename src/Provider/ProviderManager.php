<?php

declare(strict_types=1);

namespace App\Provider;

use App\Entity\Locality;
use App\Entity\Provider;
use App\Entity\ProviderCategory;
use App\Entity\ProviderPhoto;
use App\Entity\ProviderPrice;
use App\Entity\User;
use App\Establishment\Enum\EstablishmentRole;
use App\Establishment\EstablishmentManager;
use App\Establishment\EstablishmentProofStorage;
use App\Helper\MoneyHelper;
use App\Helper\StringHelper;
use App\Notification\NotificationManager;
use App\Provider\Enum\ProviderStatus;
use App\Repository\CityRepository;
use App\Repository\LocalityRepository;
use App\Repository\ProviderCategoryRepository;
use App\Repository\ProviderRepository;
use App\Repository\UserRepository;
use App\Service\FormatContext;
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
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Security\Signature\UserTokenSigner;

class ProviderManager
{
    public const MAX_PHOTOS = 24;

    public const MAX_CATEGORIES = 6;

    public const INVITATION_DAYS = 7;

    private const LOGO_DIRECTORY = 'uploads/providers/logos';

    private const LOGO_SIZE = 400;

    private const COVER_DIRECTORY = 'uploads/providers/covers';

    private const COVER_WIDTH = 1800;

    private const COVER_HEIGHT = 640;

    private const PHOTO_DIRECTORY = 'providers';

    private const PHOTO_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const DEFAULT_DECIMALS = 2;

    public function __construct(
        private ProviderRepository $providers,
        private ProviderCategoryRepository $categories,
        private UserRepository $users,
        private CityRepository $cities,
        private LocalityRepository $localities,
        private EstablishmentManager $establishments,
        private EstablishmentProofStorage $proofs,
        private ImageStorage $images,
        private UploadManagerInterface $uploads,
        private ImageManagerInterface $optimizer,
        private NotificationManager $notifications,
        private RoutingManagerInterface $routing,
        private WebsiteContext $website,
        private FormatContext $format,
        private UserPasswordHasher $hasher,
        private UserTokenSigner $signer,
    ) {
    }

    public function forOwner(User $owner): ?Provider
    {
        return $this->providers->findOneByOwner($owner);
    }

    public function get(User $owner): Provider
    {
        return $this->forOwner($owner) ?? throw new NotFoundException('provider.not_found');
    }

    public function find(int $id): Provider
    {
        return $this->providers->find($id) ?? throw new NotFoundException('provider.not_found');
    }

    public function findVisible(string $slug, ?User $viewer, bool $moderator): Provider
    {
        $provider = $this->providers->findOneBy(['slug' => $slug])
            ?? throw new NotFoundException('provider.not_found');

        if (!$provider->isApproved() && !$moderator && !$provider->isOwnedBy($viewer)) {
            throw new NotFoundException('provider.not_found');
        }

        return $provider;
    }

    public function categoryChoices(?Provider $provider = null): array
    {
        $categories = $this->categories->findEnabled();

        foreach ($provider?->getCategoryList() ?? [] as $current) {
            if (!in_array($current, $categories, true)) {
                $categories[] = $current;
            }
        }

        $choices = [];

        foreach ($categories as $category) {
            $choices[$category->getName()] = (string) $category->getId();
        }

        return $choices;
    }

    public function categoryIcons(): array
    {
        $icons = [];

        foreach ($this->categories->findAllForAdmin() as $category) {
            $icons[(string) $category->getId()] = $category->getIcon();
        }

        return $icons;
    }

    public function locality(mixed $id): ?Locality
    {
        return $this->establishments->locality($id);
    }

    public function currentLocality(Provider $provider): ?Locality
    {
        if ($provider->getCity() === null) {
            return null;
        }

        return $this->localities->findNearest(
            $provider->getCountryCode(),
            $provider->getCityName(),
            $provider->getCity()->getArea(),
            $provider->getPostalCode(),
        );
    }

    public function validateLocation(array $data): array
    {
        return $this->locality($data['locality'] ?? null) === null ? ['locality' => 'establishment.city.invalid'] : [];
    }

    public function validateLegal(array $data, ?Provider $except = null): array
    {
        $siret = $this->establishments->normalizeSiret((string) ($data['siret'] ?? ''));

        if (!$this->establishments->isSiretValid($siret)) {
            return ['siret' => 'establishment.siret.checksum'];
        }

        if ($this->providers->isSiretTaken($siret, $except)) {
            return ['siret' => 'provider.siret.taken'];
        }

        return [];
    }

    public function validateEmail(string $email): array
    {
        return $this->users->findOneBy(['email' => mb_strtolower(trim($email))]) !== null ? ['email' => 'provider.email.taken'] : [];
    }

    public function request(User $owner, array $data, UploadedFile $proof): Provider
    {
        if (!$owner->isProvider()) {
            throw new BadRequestException('provider.account_required');
        }

        if ($this->forOwner($owner) !== null) {
            throw new BadRequestException('provider.already_exists');
        }

        $provider = $this->build($owner, $data)
            ->setStatus(ProviderStatus::Pending)
            ->setSubmittedAt(new DateTimeImmutable());

        $this->applyLegal($provider, $data, $proof);
        $this->providers->save($provider, true);

        return $provider;
    }

    public function create(array $data, User $admin): Provider
    {
        $email = mb_strtolower(trim((string) $data['email']));

        if ($this->validateEmail($email) !== []) {
            throw new BadRequestException('provider.email_taken');
        }

        $owner = (new User())
            ->setEmail($email)
            ->setFirstName(trim((string) $data['firstName']))
            ->setLastName(trim((string) $data['lastName']))
            ->setRoles([User::ROLE_PROVIDER]);
        $owner->setPassword($this->hasher->hashPassword($owner, StringHelper::token(24)));
        $this->users->save($owner);

        $provider = $this->build($owner, $data)
            ->setInternal((bool) ($data['internal'] ?? false))
            ->setCreatedBy($admin)
            ->setReview(ProviderStatus::Approved, $admin, null)
            ->setSubmittedAt(new DateTimeImmutable());

        $this->providers->save($provider, true);

        if ((bool) ($data['invite'] ?? true)) {
            $this->invite($provider);
        }

        return $provider;
    }

    public function invite(Provider $provider): bool
    {
        $owner = $provider->getOwner() ?? throw new NotFoundException('provider.not_found');

        if ($owner->isBlocked()) {
            throw new BadRequestException('provider.owner_blocked');
        }

        $token = $this->signer->create($owner, UserTokenSigner::PURPOSE_RESET_PASSWORD, self::INVITATION_DAYS * 86400);

        return $this->notifications->providerInvitation(
            $provider,
            $this->routing->generate('security_password_reset', ['token' => $token], true),
            self::INVITATION_DAYS,
        );
    }

    public function setInternal(Provider $provider, bool $internal): void
    {
        $provider->setInternal($internal);
        $this->providers->save($provider, true);
    }

    public function presentation(Provider $provider): array
    {
        return [
            'name' => $provider->getName(),
            'categories' => array_map(static fn (ProviderCategory $category): string => (string) $category->getId(), $provider->getCategoryList()),
            'tagline' => $provider->getTagline(),
            'description' => $provider->getDescription(),
        ];
    }

    public function updatePresentation(Provider $provider, array $data, ?UploadedFile $logo, ?UploadedFile $cover): bool
    {
        $name = trim($data['name']);
        $renamed = $provider->isApproved() && !$provider->isInternal() && $name !== $provider->getName();
        $replaced = [];

        $provider
            ->setName($name)
            ->setCategories($this->resolveCategories($data['categories'] ?? []))
            ->setTagline($this->text($data['tagline'] ?? null))
            ->setDescription($this->text($data['description'] ?? null));

        if ($logo !== null || ($data['removeLogo'] ?? false)) {
            $replaced[self::LOGO_DIRECTORY] = $provider->getLogoPath();
            $provider->setLogoPath($logo === null ? null : $this->images->storeCropped($logo, self::LOGO_DIRECTORY, self::LOGO_SIZE, self::LOGO_SIZE));
        }

        if ($cover !== null || ($data['removeCover'] ?? false)) {
            $replaced[self::COVER_DIRECTORY] = $provider->getCoverPath();
            $provider->setCoverPath($cover === null ? null : $this->images->storeCropped($cover, self::COVER_DIRECTORY, self::COVER_WIDTH, self::COVER_HEIGHT));
        }

        if ($renamed) {
            $provider
                ->setStatus(ProviderStatus::Pending)
                ->setSubmittedAt(new DateTimeImmutable());
        }

        $this->providers->save($provider, true);

        foreach ($replaced as $directory => $path) {
            $this->images->remove($path, $directory);
        }

        return $renamed;
    }

    public function displayedRadius(int $kilometers): int
    {
        return max(1, (int) round($this->format->distanceUnit()->fromKilometers((float) $kilometers)));
    }

    public function zone(Provider $provider): array
    {
        return [
            'locality' => $this->currentLocality($provider)?->getId(),
            'postalCode' => $provider->getPostalCode(),
            'address' => $provider->getAddress(),
            'radius' => $this->displayedRadius($provider->getRadius()),
            'capacity' => $provider->getCapacity(),
        ];
    }

    public function updateZone(Provider $provider, array $data): void
    {
        $this->applyZone($provider, $data);
        $this->providers->save($provider, true);
    }

    public function contact(Provider $provider): array
    {
        return [
            'phone' => $provider->getPhone(),
            'email' => $provider->getEmail(),
            'website' => $provider->getWebsite(),
            'instagram' => $provider->getInstagram(),
            'facebook' => $provider->getFacebook(),
        ];
    }

    public function updateContact(Provider $provider, array $data): void
    {
        $provider
            ->setPhone($this->text($data['phone'] ?? null))
            ->setEmail($this->text($data['email'] ?? null))
            ->setWebsite($this->text($data['website'] ?? null))
            ->setInstagram($this->text($data['instagram'] ?? null))
            ->setFacebook($this->text($data['facebook'] ?? null));
        $this->providers->save($provider, true);
    }

    public function prices(Provider $provider): array
    {
        $decimals = $this->decimals($provider);
        $rows = [];

        foreach ($provider->getPrices() as $price) {
            $rows[$price->getId()] = [
                'section' => $price->getSection(),
                'name' => $price->getName(),
                'description' => $price->getDescription(),
                'price' => (float) MoneyHelper::fromMinor($price->getPrice(), $decimals),
            ];
        }

        return ['prices' => $rows];
    }

    public function updatePrices(Provider $provider, array $data): void
    {
        $decimals = $this->decimals($provider);

        foreach (iterator_to_array($provider->getPrices()) as $price) {
            $provider->removePrice($price);
        }

        $position = 0;

        foreach ((array) ($data['prices'] ?? []) as $row) {
            $provider->addPrice(
                (new ProviderPrice())
                    ->setSection($this->text($row['section'] ?? null))
                    ->setName(trim((string) $row['name']))
                    ->setDescription($this->text($row['description'] ?? null))
                    ->setPrice(MoneyHelper::toMinor($row['price'], $decimals))
                    ->setPosition($position++)
            );
        }

        $this->providers->save($provider, true);
    }

    public function menu(Provider $provider): array
    {
        $sections = ['' => []];

        foreach ($provider->getPrices() as $price) {
            $sections[$price->getSection() ?? ''][] = $price;
        }

        return array_filter($sections);
    }

    public function addPhotos(Provider $provider, array $files): int
    {
        $files = array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile));
        $count = $provider->getPhotos()->count();

        if ($count + count($files) > self::MAX_PHOTOS) {
            throw new BadRequestException('establishment.photos_limit', ['max' => self::MAX_PHOTOS]);
        }

        foreach ($files as $file) {
            $provider->addPhoto((new ProviderPhoto())->setPath($this->storePhoto($provider, $file))->setPosition($count++));
        }

        $this->providers->save($provider, true);

        return count($files);
    }

    public function removePhoto(Provider $provider, int $id): void
    {
        foreach ($provider->getPhotos() as $photo) {
            if ($photo->getId() === $id) {
                $provider->removePhoto($photo);
                $this->providers->save($provider, true);
                $this->deletePhotoFile($photo->getPath());

                return;
            }
        }

        throw new NotFoundException('establishment.photo_not_found');
    }

    public function movePhoto(Provider $provider, int $id, int $direction): void
    {
        $photos = array_values(iterator_to_array($provider->getPhotos()));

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

                $this->providers->save($provider, true);
            }

            return;
        }

        throw new NotFoundException('establishment.photo_not_found');
    }

    public function canSubmitLegal(Provider $provider): bool
    {
        return !$provider->isInternal() && ($provider->isRejected() || !$provider->hasLegal());
    }

    public function submitLegal(Provider $provider, array $data, UploadedFile $proof): bool
    {
        if (!$this->canSubmitLegal($provider)) {
            throw new BadRequestException('provider.resubmit_forbidden');
        }

        $resubmitted = $provider->isRejected();
        $this->applyLegal($provider, $data, $proof);

        if ($resubmitted) {
            $provider
                ->setStatus(ProviderStatus::Pending)
                ->setReviewNote(null)
                ->setSubmittedAt(new DateTimeImmutable());
        }

        $this->providers->save($provider, true);

        return $resubmitted;
    }

    public function approve(Provider $provider, User $reviewer): void
    {
        $provider->setReview(ProviderStatus::Approved, $reviewer, null);
        $this->providers->save($provider, true);
        $this->notifications->providerReviewed($provider, 'provider_approved', $this->routing->generate('provider_show', ['slug' => $provider->getSlug()], true));
    }

    public function reject(Provider $provider, User $reviewer, string $note): void
    {
        $this->decide($provider, $reviewer, $note, ProviderStatus::Rejected, 'provider_rejected');
    }

    public function suspend(Provider $provider, User $reviewer, string $note): void
    {
        $this->decide($provider, $reviewer, $note, ProviderStatus::Suspended, 'provider_suspended');
    }

    public function proofPath(Provider $provider): string
    {
        return $this->proofs->path($provider->getProofPath())
            ?? throw new NotFoundException('establishment.proof_missing');
    }

    private function build(User $owner, array $data): Provider
    {
        $provider = (new Provider())
            ->setOwner($owner)
            ->setName(trim((string) $data['name']))
            ->setCategories($this->resolveCategories($data['categories'] ?? []))
            ->setCurrency($this->website->currency()?->getCode() ?? Provider::DEFAULT_CURRENCY);

        $this->applyZone($provider, $data);

        return $provider;
    }

    private function decide(Provider $provider, User $reviewer, string $note, ProviderStatus $status, string $notification): void
    {
        $note = trim($note);

        if ($note === '') {
            throw new BadRequestException('establishment.note_required');
        }

        $provider->setReview($status, $reviewer, mb_substr($note, 0, 1000));
        $this->providers->save($provider, true);
        $this->notifications->providerReviewed($provider, $notification, $this->routing->generate('settings_provider_edit', ['tab' => 'legal'], true), $provider->getReviewNote());
    }

    private function resolveCategories(mixed $ids): array
    {
        $categories = [];

        foreach (array_slice(array_values(array_unique(array_map('intval', (array) $ids))), 0, self::MAX_CATEGORIES) as $id) {
            $category = $this->categories->find($id);

            if ($category !== null) {
                $categories[] = $category;
            }
        }

        if ($categories === []) {
            throw new BadRequestException('provider.categories_required');
        }

        return $categories;
    }

    private function applyZone(Provider $provider, array $data): void
    {
        $locality = $this->locality($data['locality'] ?? null)
            ?? throw new NotFoundException('city.not_found');

        $position = $this->localities->findNearest(
            $locality->getCountryCode(),
            $locality->getName(),
            $locality->getArea(),
            (string) $data['postalCode'],
        ) ?? $locality;

        $provider
            ->setAddress(trim((string) $data['address']))
            ->setPostalCode(trim((string) $data['postalCode']))
            ->setCity($this->cities->findOrCreate($locality))
            ->setRegion($locality->getArea())
            ->setCoordinates($position->getLatitude(), $position->getLongitude())
            ->setRadius($this->storedRadius($provider, $data['radius'] ?? null))
            ->setCapacity((int) ($data['capacity'] ?? $provider->getCapacity()));
    }

    private function storedRadius(Provider $provider, mixed $radius): int
    {
        if ($radius === null || (int) $radius === $this->displayedRadius($provider->getRadius())) {
            return $provider->getRadius();
        }

        return (int) round($this->format->distanceUnit()->toKilometers((float) $radius));
    }

    private function applyLegal(Provider $provider, array $data, UploadedFile $proof): void
    {
        $siret = $this->establishments->normalizeSiret((string) $data['siret']);

        if (!$this->establishments->isSiretValid($siret)) {
            throw new BadRequestException('establishment.siret_invalid');
        }

        [$name, $original] = $this->proofs->store($proof);
        $previous = $provider->getProofPath();

        $provider
            ->setLegalName(trim((string) $data['legalName']))
            ->setSiret($siret)
            ->setVatNumber(($vat = $this->text($data['vatNumber'] ?? null)) === null ? null : strtoupper((string) preg_replace('/\s/', '', $vat)))
            ->setRequesterRole(EstablishmentRole::from((string) $data['requesterRole']))
            ->setProofPath($name)
            ->setProofName($original);

        if ($previous !== null && $previous !== $name) {
            $this->proofs->remove($previous);
        }
    }

    private function storePhoto(Provider $provider, UploadedFile $file): string
    {
        try {
            $path = $this->uploads->store($file, self::PHOTO_DIRECTORY . '/' . $provider->getId(), [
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

    private function decimals(Provider $provider): int
    {
        return $this->website->findCurrency($provider->getCurrency())?->getDecimals() ?? self::DEFAULT_DECIMALS;
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
