<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Establishment\Enum\EstablishmentRole;
use App\Provider\Enum\ProviderStatus;
use App\Repository\ProviderRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: ProviderRepository::class)]
#[ORM\Index(columns: ['slug'], unique: true)]
#[ORM\Index(columns: ['owner'], unique: true)]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['latitude', 'longitude'])]
class Provider
{
    use IdTrait;
    use TimestampableTrait;
    use SlugTrait;

    public const DEFAULT_CURRENCY = 'EUR';

    public const DEFAULT_RADIUS = 50;

    public const MAX_RADIUS = 1000;

    public const DEFAULT_CAPACITY = 1;

    public const MAX_CAPACITY = 50;

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $owner = null;

    #[ORM\Column]
    private bool $internal = false;

    #[ORM\Column(length: 20)]
    private ProviderStatus $status = ProviderStatus::Pending;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\ManyToMany(ProviderCategory::class, joinTable: 'provider_category_link', joinColumn: 'provider_id', inverseJoinColumn: 'category_id')]
    private CollectionInterface $categories;

    #[ORM\Column(length: 160, nullable: true)]
    private ?string $tagline = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(nullable: true)]
    private ?string $logoPath = null;

    #[ORM\Column(nullable: true)]
    private ?string $coverPath = null;

    #[ORM\Column(length: 150)]
    private string $legalName = '';

    #[ORM\Column(length: 14)]
    private string $siret = '';

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $vatNumber = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?EstablishmentRole $requesterRole = null;

    #[ORM\Column(nullable: true)]
    private ?string $proofPath = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $proofName = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(nullable: true)]
    private ?string $website = null;

    #[ORM\Column(nullable: true)]
    private ?string $instagram = null;

    #[ORM\Column(nullable: true)]
    private ?string $facebook = null;

    #[ORM\Column(length: 150)]
    private string $address = '';

    #[ORM\Column(length: 12)]
    private string $postalCode = '';

    #[ORM\ManyToOne(City::class, nullable: false)]
    private ?City $city = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $region = null;

    #[ORM\Column(nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column(type: 'smallint')]
    private int $radius = self::DEFAULT_RADIUS;

    #[ORM\Column(type: 'smallint')]
    private int $capacity = self::DEFAULT_CAPACITY;

    #[ORM\Column(length: 3)]
    private string $currency = self::DEFAULT_CURRENCY;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reviewNote = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $reviewedAt = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $reviewedBy = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\Column]
    private ?DateTimeImmutable $submittedAt = null;

    #[ORM\OneToMany(ProviderPrice::class, mappedBy: 'provider', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $prices;

    #[ORM\OneToMany(ProviderPhoto::class, mappedBy: 'provider', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $photos;

    public function __construct()
    {
        $this->categories = new ArrayCollection();
        $this->prices = new ArrayCollection();
        $this->photos = new ArrayCollection();
    }

    protected function getSlugSource(): ?string
    {
        return $this->name;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function isInternal(): bool
    {
        return $this->internal;
    }

    public function setInternal(bool $internal): static
    {
        $this->internal = $internal;

        return $this;
    }

    public function getStatus(): ProviderStatus
    {
        return $this->status;
    }

    public function setStatus(ProviderStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCategories(): CollectionInterface
    {
        return $this->categories;
    }

    public function getCategoryList(): array
    {
        $categories = iterator_to_array($this->categories, false);
        usort($categories, static fn (ProviderCategory $a, ProviderCategory $b): int => [$a->getPosition(), $a->getId()] <=> [$b->getPosition(), $b->getId()]);

        return $categories;
    }

    public function getMainCategory(): ?ProviderCategory
    {
        return $this->getCategoryList()[0] ?? null;
    }

    public function getIcon(): string
    {
        return $this->getMainCategory()?->getIcon() ?? ProviderCategory::DEFAULT_ICON;
    }

    public function hasCategory(ProviderCategory $category): bool
    {
        foreach ($this->categories as $item) {
            if ($item->getId() === $category->getId()) {
                return true;
            }
        }

        return false;
    }

    public function setCategories(array $categories): static
    {
        foreach (iterator_to_array($this->categories, false) as $category) {
            if (!in_array($category, $categories, true)) {
                $this->categories->removeElement($category);
            }
        }

        foreach ($categories as $category) {
            if (!$this->categories->contains($category)) {
                $this->categories->add($category);
            }
        }

        return $this;
    }

    public function getTagline(): ?string
    {
        return $this->tagline;
    }

    public function setTagline(?string $tagline): static
    {
        $this->tagline = $tagline;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getLogoPath(): ?string
    {
        return $this->logoPath;
    }

    public function setLogoPath(?string $logoPath): static
    {
        $this->logoPath = $logoPath;

        return $this;
    }

    public function getCoverPath(): ?string
    {
        return $this->coverPath;
    }

    public function setCoverPath(?string $coverPath): static
    {
        $this->coverPath = $coverPath;

        return $this;
    }

    public function getLegalName(): string
    {
        return $this->legalName;
    }

    public function setLegalName(string $legalName): static
    {
        $this->legalName = $legalName;

        return $this;
    }

    public function getSiret(): string
    {
        return $this->siret;
    }

    public function setSiret(string $siret): static
    {
        $this->siret = $siret;

        return $this;
    }

    public function hasLegal(): bool
    {
        return $this->siret !== '';
    }

    public function getVatNumber(): ?string
    {
        return $this->vatNumber;
    }

    public function setVatNumber(?string $vatNumber): static
    {
        $this->vatNumber = $vatNumber;

        return $this;
    }

    public function getRequesterRole(): ?EstablishmentRole
    {
        return $this->requesterRole;
    }

    public function setRequesterRole(?EstablishmentRole $requesterRole): static
    {
        $this->requesterRole = $requesterRole;

        return $this;
    }

    public function getProofPath(): ?string
    {
        return $this->proofPath;
    }

    public function setProofPath(?string $proofPath): static
    {
        $this->proofPath = $proofPath;

        return $this;
    }

    public function getProofName(): ?string
    {
        return $this->proofName;
    }

    public function setProofName(?string $proofName): static
    {
        $this->proofName = $proofName;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): static
    {
        $this->website = $website;

        return $this;
    }

    public function getInstagram(): ?string
    {
        return $this->instagram;
    }

    public function setInstagram(?string $instagram): static
    {
        $this->instagram = $instagram;

        return $this;
    }

    public function getFacebook(): ?string
    {
        return $this->facebook;
    }

    public function setFacebook(?string $facebook): static
    {
        $this->facebook = $facebook;

        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function setPostalCode(string $postalCode): static
    {
        $this->postalCode = $postalCode;

        return $this;
    }

    public function getCity(): ?City
    {
        return $this->city;
    }

    public function setCity(City $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getRegion(): ?string
    {
        return $this->region;
    }

    public function setRegion(?string $region): static
    {
        $this->region = $region;

        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setCoordinates(?float $latitude, ?float $longitude): static
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;

        return $this;
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function getRadius(): int
    {
        return $this->radius;
    }

    public function setRadius(int $radius): static
    {
        $this->radius = max(1, min(self::MAX_RADIUS, $radius));

        return $this;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function setCapacity(int $capacity): static
    {
        $this->capacity = max(1, min(self::MAX_CAPACITY, $capacity));

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    public function getReviewNote(): ?string
    {
        return $this->reviewNote;
    }

    public function setReviewNote(?string $reviewNote): static
    {
        $this->reviewNote = $reviewNote;

        return $this;
    }

    public function getReviewedAt(): ?DateTimeImmutable
    {
        return $this->reviewedAt;
    }

    public function getReviewedBy(): ?User
    {
        return $this->reviewedBy;
    }

    public function setReview(ProviderStatus $status, ?User $reviewer, ?string $note): static
    {
        $this->status = $status;
        $this->reviewedBy = $reviewer;
        $this->reviewNote = $note;
        $this->reviewedAt = new DateTimeImmutable();

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getSubmittedAt(): ?DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function setSubmittedAt(DateTimeImmutable $submittedAt): static
    {
        $this->submittedAt = $submittedAt;

        return $this;
    }

    public function getCityName(): string
    {
        return $this->city?->getName() ?? '';
    }

    public function getCountryCode(): string
    {
        return $this->city?->getCountryCode() ?? '';
    }

    public function getFullAddress(): string
    {
        return implode(', ', array_filter([$this->address, trim($this->postalCode . ' ' . $this->getCityName())]));
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->owner !== null && $this->owner->getId() === $user->getId();
    }

    public function isPending(): bool
    {
        return $this->status === ProviderStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === ProviderStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === ProviderStatus::Rejected;
    }

    public function isSuspended(): bool
    {
        return $this->status === ProviderStatus::Suspended;
    }

    public function getPrices(): CollectionInterface
    {
        return $this->prices;
    }

    public function addPrice(ProviderPrice $price): static
    {
        if (!$this->prices->contains($price)) {
            $this->prices->add($price);
        }

        $price->setProvider($this);

        return $this;
    }

    public function removePrice(ProviderPrice $price): static
    {
        $this->prices->removeElement($price);

        return $this;
    }

    public function getPhotos(): CollectionInterface
    {
        return $this->photos;
    }

    public function addPhoto(ProviderPhoto $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
        }

        $photo->setProvider($this);

        return $this;
    }

    public function removePhoto(ProviderPhoto $photo): static
    {
        $this->photos->removeElement($photo);

        return $this;
    }
}
