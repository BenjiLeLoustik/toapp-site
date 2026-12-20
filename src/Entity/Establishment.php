<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SlugTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Establishment\Enum\EstablishmentAmenity;
use App\Establishment\Enum\EstablishmentRole;
use App\Establishment\Enum\EstablishmentStatus;
use App\Establishment\Enum\EstablishmentType;
use App\Repository\EstablishmentRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Collection\ArrayCollection;
use NeoPHP\Package\Orm\Contract\CollectionInterface;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: EstablishmentRepository::class)]
#[ORM\Index(columns: ['slug'], unique: true)]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['siret'])]
class Establishment
{
    use IdTrait;
    use TimestampableTrait;
    use SlugTrait;

    public const DEFAULT_CURRENCY = 'EUR';

    #[ORM\ManyToOne(User::class, nullable: false, onDelete: 'CASCADE')]
    private ?User $owner = null;

    #[ORM\Column(length: 20)]
    private EstablishmentStatus $status = EstablishmentStatus::Pending;

    #[ORM\Column(length: 150)]
    private string $name = '';

    #[ORM\Column(length: 30)]
    private EstablishmentType $type = EstablishmentType::Bar;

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

    #[ORM\Column(length: 20)]
    private EstablishmentRole $requesterRole = EstablishmentRole::Owner;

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

    #[ORM\Column(nullable: true)]
    private ?int $capacity = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $priceLevel = null;

    #[ORM\Column(type: 'json')]
    private array $amenities = [];

    #[ORM\Column(nullable: true)]
    private ?string $hoursNote = null;

    #[ORM\Column(length: 3)]
    private string $currency = self::DEFAULT_CURRENCY;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reviewNote = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $reviewedAt = null;

    #[ORM\ManyToOne(User::class, onDelete: 'SET NULL')]
    private ?User $reviewedBy = null;

    #[ORM\Column]
    private ?DateTimeImmutable $submittedAt = null;

    #[ORM\OneToMany(EstablishmentHour::class, mappedBy: 'establishment', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $hours;

    #[ORM\OneToMany(EstablishmentPrice::class, mappedBy: 'establishment', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $prices;

    #[ORM\OneToMany(EstablishmentPhoto::class, mappedBy: 'establishment', cascade: ['persist', 'remove'], orphanRemoval: true, orderBy: ['position' => 'ASC'])]
    private CollectionInterface $photos;

    public function __construct()
    {
        $this->hours = new ArrayCollection();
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

    public function getStatus(): EstablishmentStatus
    {
        return $this->status;
    }

    public function setStatus(EstablishmentStatus $status): static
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

    public function getType(): EstablishmentType
    {
        return $this->type;
    }

    public function setType(EstablishmentType $type): static
    {
        $this->type = $type;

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

    public function getVatNumber(): ?string
    {
        return $this->vatNumber;
    }

    public function setVatNumber(?string $vatNumber): static
    {
        $this->vatNumber = $vatNumber;

        return $this;
    }

    public function getRequesterRole(): EstablishmentRole
    {
        return $this->requesterRole;
    }

    public function setRequesterRole(EstablishmentRole $requesterRole): static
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

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function setCapacity(?int $capacity): static
    {
        $this->capacity = $capacity;

        return $this;
    }

    public function getPriceLevel(): ?int
    {
        return $this->priceLevel;
    }

    public function setPriceLevel(?int $priceLevel): static
    {
        $this->priceLevel = $priceLevel;

        return $this;
    }

    public function getAmenities(): array
    {
        return $this->amenities;
    }

    public function getHoursNote(): ?string
    {
        return $this->hoursNote;
    }

    public function setHoursNote(?string $hoursNote): static
    {
        $this->hoursNote = $hoursNote;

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

    public function getSubmittedAt(): ?DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function setSubmittedAt(DateTimeImmutable $submittedAt): static
    {
        $this->submittedAt = $submittedAt;

        return $this;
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

    public function setReview(EstablishmentStatus $status, ?User $reviewer, ?string $note): static
    {
        $this->status = $status;
        $this->reviewedBy = $reviewer;
        $this->reviewNote = $note;
        $this->reviewedAt = new DateTimeImmutable();

        return $this;
    }

    public function getAmenityCases(): array
    {
        return array_values(array_filter(array_map(
            static fn (mixed $value): ?EstablishmentAmenity => is_string($value) ? EstablishmentAmenity::tryFrom($value) : null,
            $this->amenities,
        )));
    }

    public function setAmenities(array $amenities): static
    {
        $values = [];

        foreach ($amenities as $amenity) {
            $amenity = $amenity instanceof EstablishmentAmenity ? $amenity : EstablishmentAmenity::tryFrom((string) $amenity);

            if ($amenity !== null) {
                $values[] = $amenity->value;
            }
        }

        $this->amenities = array_values(array_unique($values));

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
        return $this->status === EstablishmentStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === EstablishmentStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === EstablishmentStatus::Rejected;
    }

    public function isSuspended(): bool
    {
        return $this->status === EstablishmentStatus::Suspended;
    }

    public function getHours(): CollectionInterface
    {
        return $this->hours;
    }

    public function addHour(EstablishmentHour $hour): static
    {
        if (!$this->hours->contains($hour)) {
            $this->hours->add($hour);
        }

        $hour->setEstablishment($this);

        return $this;
    }

    public function removeHour(EstablishmentHour $hour): static
    {
        $this->hours->removeElement($hour);

        return $this;
    }

    public function getPrices(): CollectionInterface
    {
        return $this->prices;
    }

    public function addPrice(EstablishmentPrice $price): static
    {
        if (!$this->prices->contains($price)) {
            $this->prices->add($price);
        }

        $price->setEstablishment($this);

        return $this;
    }

    public function removePrice(EstablishmentPrice $price): static
    {
        $this->prices->removeElement($price);

        return $this;
    }

    public function getPhotos(): CollectionInterface
    {
        return $this->photos;
    }

    public function addPhoto(EstablishmentPhoto $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
        }

        $photo->setEstablishment($this);

        return $this;
    }

    public function removePhoto(EstablishmentPhoto $photo): static
    {
        $this->photos->removeElement($photo);

        return $this;
    }
}
