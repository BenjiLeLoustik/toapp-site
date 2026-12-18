<?php

declare(strict_types=1);

namespace App\Access;

use App\Entity\AdminRole;
use App\Entity\User;
use App\Repository\AdminRoleRepository;
use App\Repository\UserRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Ordering\PositionSorter;
use App\Shared\Translation\ContentLocales;
use NeoPHP\Package\Security\SecurityManagerInterface;

class AdminRoleManager
{
    public function __construct(
        private AdminRoleRepository $roles,
        private UserRepository $users,
        private ContentLocales $locales,
        private PositionSorter $sorter,
        private SecurityManagerInterface $security,
    ) {
    }

    public function find(int $id): AdminRole
    {
        return $this->roles->find($id) ?? throw new NotFoundException('admin_role.not_found');
    }

    public function create(array $data): AdminRole
    {
        $role = (new AdminRole())->setPosition($this->sorter->next($this->roles));

        $this->applyTranslation($role, $this->locales->source(), $data);
        $this->applySettings($role, $data);
        $this->roles->save($role, true);

        return $role;
    }

    public function settings(AdminRole $role): array
    {
        return [
            'icon' => $role->getIcon(),
            'color' => $role->getColor(),
            'fullAccess' => $role->hasFullAccess(),
            'permissions' => $role->getPermissions(),
            'dashboard' => $role->getDashboard(),
        ];
    }

    public function updateSettings(AdminRole $role, array $data): void
    {
        if (!$data['fullAccess'] && $this->isCurrent($role)) {
            throw new BadRequestException('admin_role.own_access');
        }

        $this->applySettings($role, $data);
        $this->roles->save($role, true);
    }

    public function translation(AdminRole $role, string $locale): array
    {
        $translation = $role->getTranslation($locale);

        return [
            'name' => $translation?->getName(),
            'description' => $translation?->getDescription(),
        ];
    }

    public function saveTranslation(AdminRole $role, string $locale, array $data): void
    {
        $this->applyTranslation($role, $locale, $data);
        $this->roles->save($role, true);
    }

    public function removeTranslation(AdminRole $role, string $locale): void
    {
        if ($locale === $this->locales->source()) {
            throw new BadRequestException('locale.source_required');
        }

        $translation = $role->getTranslation($locale) ?? throw new NotFoundException('locale.not_found');
        $role->removeTranslation($translation);
        $this->roles->save($role, true);
    }

    public function delete(AdminRole $role): void
    {
        $members = $this->users->count(['adminRole' => $role]);

        if ($members > 0) {
            throw new BadRequestException('admin_role.in_use', ['count' => $members]);
        }

        $this->roles->delete($role, true);
    }

    public function isCurrent(AdminRole $role): bool
    {
        $user = $this->security->getUser();

        return $user instanceof User && $user->getAdminRole()?->getId() === $role->getId();
    }

    private function applyTranslation(AdminRole $role, string $locale, array $data): void
    {
        $name = trim((string) $data['name']);

        foreach ($this->roles->findAllOrdered() as $other) {
            $used = $other->getTranslation($locale)?->getName();

            if ($used !== null && $other->getId() !== $role->getId() && mb_strtolower($used) === mb_strtolower($name)) {
                throw new BadRequestException('admin_role.name_taken');
            }
        }

        $role->getOrCreateTranslation($locale)
            ->setName($name)
            ->setDescription($data['description'] ?? null);
    }

    private function applySettings(AdminRole $role, array $data): void
    {
        if (!$data['fullAccess'] && $data['permissions'] === []) {
            throw new BadRequestException('admin_role.no_access');
        }

        $role
            ->setIcon((string) $data['icon'])
            ->setColor((string) $data['color'])
            ->setFullAccess((bool) $data['fullAccess'])
            ->setPermissions($data['fullAccess'] ? [] : $data['permissions'])
            ->setDashboard($data['dashboard']);
    }
}
