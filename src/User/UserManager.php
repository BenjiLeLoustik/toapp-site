<?php

declare(strict_types=1);

namespace App\User;

use App\Access\Enum\AdminPermission;
use App\Entity\User;
use App\Profile\Enum\UserVoteType;
use App\Repository\AdminRoleRepository;
use App\Repository\UserRepository;
use App\Repository\UserVoteRepository;
use App\Security\RegistrationManager;
use App\Shared\Exception\AccessDeniedException;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Security\SecurityManagerInterface;

class UserManager
{
    private const FIREWALL = 'main';

    public function __construct(
        private UserRepository $users,
        private AdminRoleRepository $roles,
        private UserVoteRepository $votes,
        private RegistrationManager $registration,
        private UserPasswordHasher $hasher,
        private SecurityManagerInterface $security,
        private AccountEraser $eraser,
        private UserLocation $location,
    ) {
    }

    public function find(int $id): User
    {
        return $this->users->findOneBy(['id' => $id, 'deletedAt' => null]) ?? throw new NotFoundException('profile.not_found');
    }

    public function create(array $data): User
    {
        $user = new User();
        $this->apply($user, $data);
        $user->setPassword($this->hasher->hashPassword($user, (string) $data['password']));
        $this->users->save($user, true);

        return $user;
    }

    public function data(User $user): array
    {
        return [
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'email' => $user->getEmail(),
            ...$this->location->data($user),
            'bio' => $user->getBio(),
            'adminRole' => $user->getAdminRole()?->getId(),
        ];
    }

    public function update(User $user, array $data): void
    {
        $this->assertManageable($user);
        $this->apply($user, $data);
        $this->location->apply($user, $data);
        $user->setBio($data['bio'] ?? null);
        $this->users->save($user, true);
    }

    public function block(User $user): void
    {
        $this->assertNotCurrent($user);
        $this->assertManageable($user);
        $this->users->save($user->setBlocked(true), true);
        $this->security->revokeAllRememberMeTokens($user, self::FIREWALL);
    }

    public function unblock(User $user): void
    {
        $this->assertManageable($user);
        $this->users->save($user->setBlocked(false), true);
    }

    public function isDeletable(User $user): bool
    {
        return !$this->isCurrent($user)
            && $this->isManageable($user);
    }

    public function isManageable(User $user): bool
    {
        return $user->getAdminRole() === null || $this->canAssignRoles();
    }

    public function assertManageable(User $user): void
    {
        if (!$this->isManageable($user)) {
            throw new AccessDeniedException('user.protected');
        }
    }

    public function roleChoices(): array
    {
        $choices = [];

        if ($this->canAssignRoles()) {
            foreach ($this->roles->findAllOrdered() as $role) {
                $choices[$role->translate()?->getName() ?? (string) $role->getId()] = $role->getId();
            }
        }

        return $choices;
    }

    public function isCurrent(User $user): bool
    {
        $current = $this->security->getUser();

        return $current instanceof User && $current->getId() === $user->getId();
    }

    public function delete(User $user): void
    {
        $this->assertNotCurrent($user);
        $this->assertManageable($user);

        $this->eraser->erase($user);
    }

    public function resetTwoFactor(User $user): void
    {
        $this->assertManageable($user);
        $this->users->save($user->setTwoFactor(null), true);
    }

    public function removeReview(User $user, int $reviewId): void
    {
        $review = $this->votes->findOneBy(['id' => $reviewId, 'target' => $user])
            ?? throw new NotFoundException('profile.review_not_found');
        $this->votes->delete($review, true);
    }

    public function deleteReview(int $id): void
    {
        $review = $this->votes->findOneBy(['id' => $id, 'type' => UserVoteType::Trust])
            ?? throw new NotFoundException('profile.review_not_found');
        $this->votes->delete($review, true);
    }

    private function apply(User $user, array $data): void
    {
        $this->applyRole($user, $data);
        $email = mb_strtolower(trim((string) $data['email']));

        if ($email !== $user->getEmail() && $this->registration->isEmailTaken($email)) {
            throw new BadRequestException('register.email_taken');
        }

        $user
            ->setFirstName(trim((string) $data['firstName']))
            ->setLastName(trim((string) $data['lastName']))
            ->setEmail($email);
    }

    private function applyRole(User $user, array $data): void
    {
        if (!array_key_exists('adminRole', $data) || !$this->canAssignRoles()) {
            return;
        }

        $role = $data['adminRole'] === null || $data['adminRole'] === '' ? null : $this->roles->find((int) $data['adminRole']);

        if ($this->isCurrent($user) && $role?->hasFullAccess() !== true) {
            throw new BadRequestException('user.own_role');
        }

        $user->setAdminRole($role);
    }

    private function canAssignRoles(): bool
    {
        return $this->security->isGranted(AdminPermission::Roles->value);
    }

    private function assertNotCurrent(User $user): void
    {
        if ($this->isCurrent($user)) {
            throw new BadRequestException('user.own_account');
        }
    }
}
