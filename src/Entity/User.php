<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Entity\Trait\SoftDeletableTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Event\Enum\BoostFormat;
use App\Helper\StringHelper;
use App\Notification\Enum\NotificationType;
use App\Repository\UserRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Security\Contract\PasswordAuthenticatedUserInterface;
use NeoPHP\Package\Security\Contract\TwoFactorUserInterface;
use NeoPHP\Package\Security\Contract\UserInterface;

#[ORM\Entity(repository: UserRepository::class)]
class User implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorUserInterface
{
    use IdTrait;
    use TimestampableTrait;
    use SoftDeletableTrait;

    public const ROLE_ADMIN = 'ROLE_ADMIN';

    public const ROLE_PROVIDER = 'ROLE_PROVIDER';

    public const DEFAULT_PASSWORD = 'defaultPassword';

    private const PUBLIC_ID_BYTES = 8;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100)]
    private string $firstName = '';

    #[ORM\Column(length: 100)]
    private string $lastName = '';

    #[ORM\Column(length: 16, unique: true)]
    private string $publicId;

    #[ORM\Column(nullable: true)]
    private ?string $avatarPath = null;

    #[ORM\Column(nullable: true)]
    private ?string $bannerPath = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $location = null;

    #[ORM\Column(length: 2, nullable: true)]
    private ?string $countryCode = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bio = null;

    #[ORM\Column]
    private bool $attendanceVisible = true;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $preferences = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $blockedAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $termsAcceptedAt = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $totpSecret = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $backupCodes = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?BoostFormat $eventFormat = null;

    #[ORM\ManyToOne(AdminRole::class, nullable: true, onDelete: 'SET NULL')]
    private ?AdminRole $adminRole = null;

    public function __construct()
    {
        $this->publicId = StringHelper::token(self::PUBLIC_ID_BYTES);
    }

    public function getEventFormat(): ?BoostFormat
    {
        return $this->eventFormat;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([
            ...array_diff($this->roles, [self::ROLE_ADMIN]),
            ...($this->adminRole === null ? [] : [self::ROLE_ADMIN]),
            'ROLE_USER',
        ]));
    }

    public function setRoles(array $roles): static
    {
        $this->roles = array_values(array_unique($roles));

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this->setPreferences([self::DEFAULT_PASSWORD => null]);
    }

    public function hasDefaultPassword(): bool
    {
        return $this->getPreference(self::DEFAULT_PASSWORD) === true;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getPublicId(): string
    {
        return $this->publicId;
    }

    public function getAvatarPath(): ?string
    {
        return $this->avatarPath;
    }

    public function setAvatarPath(?string $avatarPath): static
    {
        $this->avatarPath = $avatarPath;

        return $this;
    }

    public function getBannerPath(): ?string
    {
        return $this->bannerPath;
    }

    public function setBannerPath(?string $bannerPath): static
    {
        $this->bannerPath = $bannerPath;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = trim((string) $location) ?: null;

        return $this;
    }

    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    public function setCountryCode(?string $countryCode): static
    {
        $this->countryCode = $countryCode === null || $countryCode === '' ? null : strtoupper($countryCode);

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = trim((string) $bio) ?: null;

        return $this;
    }

    public function getPreferences(): array
    {
        return $this->preferences ?? [];
    }

    public function getPreference(string $name): mixed
    {
        return $this->preferences[$name] ?? null;
    }

    public function setPreferences(array $preferences): static
    {
        $preferences = array_filter(
            [...$this->getPreferences(), ...$preferences],
            static fn (mixed $value): bool => $value !== null
        );
        $this->preferences = $preferences === [] ? null : $preferences;

        return $this;
    }

    public function wantsNotification(NotificationType $type): bool
    {
        return ($this->getPreference('notifications')[$type->value] ?? true) === true;
    }

    public function isAttendanceVisible(): bool
    {
        return $this->attendanceVisible;
    }

    public function setAttendanceVisible(bool $attendanceVisible): static
    {
        $this->attendanceVisible = $attendanceVisible;

        return $this;
    }

    public function getBlockedAt(): ?DateTimeImmutable
    {
        return $this->blockedAt;
    }

    public function isBlocked(): bool
    {
        return $this->blockedAt !== null;
    }

    public function setBlocked(bool $blocked): static
    {
        $this->blockedAt = $blocked ? $this->blockedAt ?? new DateTimeImmutable() : null;

        return $this;
    }

    public function getTermsAcceptedAt(): ?DateTimeImmutable
    {
        return $this->termsAcceptedAt;
    }

    public function acceptTerms(): static
    {
        $this->termsAcceptedAt = new DateTimeImmutable();

        return $this;
    }

    public function getTotpSecret(): ?string
    {
        return $this->totpSecret;
    }

    public function hasTwoFactor(): bool
    {
        return $this->totpSecret !== null;
    }

    public function getBackupCodeHashes(): array
    {
        return $this->backupCodes ?? [];
    }

    public function setTwoFactor(?string $secret, array $backupCodeHashes = []): static
    {
        $this->totpSecret = $secret;
        $this->backupCodes = $secret === null ? null : array_values($backupCodeHashes);

        return $this;
    }

    public function anonymize(string $name, string $email, string $password): static
    {
        $this->email = $email;
        $this->password = $password;
        $this->firstName = $name;
        $this->lastName = '';
        $this->roles = [];
        $this->avatarPath = $this->bannerPath = $this->location = $this->countryCode = $this->bio = $this->preferences = null;
        $this->attendanceVisible = false;
        $this->adminRole = null;
        $this->setTwoFactor(null);

        return $this->setBlocked(true)->softDelete();
    }

    public function isProvider(): bool
    {
        return in_array(self::ROLE_PROVIDER, $this->roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->adminRole !== null;
    }

    public function getAdminRole(): ?AdminRole
    {
        return $this->adminRole;
    }

    public function setAdminRole(?AdminRole $adminRole): static
    {
        $this->adminRole = $adminRole;

        return $this;
    }
}
