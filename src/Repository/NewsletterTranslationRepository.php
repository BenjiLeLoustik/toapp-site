<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\NewsletterTranslation;
use NeoPHP\Package\Orm\Contract\AbstractRepository;

class NewsletterTranslationRepository extends AbstractRepository
{
    protected string $entityClass = NewsletterTranslation::class;
}
