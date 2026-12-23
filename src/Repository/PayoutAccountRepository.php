<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PayoutAccount;
use App\Entity\User;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class PayoutAccountRepository extends AbstractRepository
{
    protected string $entityClass = PayoutAccount::class;

    public function findOneForUser(User $user, bool $live): ?PayoutAccount
    {
        return $this->findOneBy(['user' => $user, 'live' => $live]);
    }
}
