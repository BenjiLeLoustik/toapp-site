<?php

declare(strict_types=1);

namespace App\Reset;

use App\Entity\User;
use App\Service\ImageStorage;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\TranslationStorage;
use App\Website\WebsiteContext;
use NeoPHP\Component\Cache\CacheManagerInterface;
use NeoPHP\Component\Database\Contract\ConnectionInterface;
use NeoPHP\Package\Orm\OrmManagerInterface;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;

class SiteReset
{
    private const KEPT_TABLES = ['neo_migrations'];

    public function __construct(
        private OrmManagerInterface $orm,
        private DefaultContent $content,
        private UserPasswordHasher $hasher,
        private WebsiteContext $website,
        private ImageStorage $images,
        private TranslationStorage $translations,
        private CacheManagerInterface $caches,
    ) {
    }

    public function reset(User $user, string $siteName, string $password): void
    {
        if (trim($siteName) !== $this->website->name()) {
            throw new BadRequestException('reset.wrong_name');
        }

        if (!$this->hasher->isPasswordValid($user, $password)) {
            throw new BadRequestException('settings.wrong_password');
        }

        $this->orm->clear();
        $this->orm->transactional(function (): void {
            $this->empty($this->orm->getConnection());
            $this->content->create();
        });

        $this->images->clear();
        $this->translations->clear();

        foreach ($this->caches->getPoolNames() as $pool) {
            $this->caches->pool($pool)->clear();
        }
    }

    private function empty(ConnectionInterface $connection): void
    {
        $tables = $connection->fetchFirstColumn("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach (array_diff($tables, self::KEPT_TABLES) as $table) {
                $connection->executeStatement('DELETE FROM ' . $connection->quoteIdentifier((string) $table));
            }
        } finally {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
