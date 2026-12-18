<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\EnabledTrait;
use App\Entity\Trait\IdTrait;
use App\Entity\Trait\PositionTrait;
use App\Entity\Trait\TimestampableTrait;
use App\Page\Enum\PageType;
use App\Repository\WebsitePageRepository;
use NeoPHP\Package\Orm\Contract\TranslatableInterface;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Translatable\TranslatableTrait;

#[ORM\Entity(repository: WebsitePageRepository::class)]
class WebsitePage implements TranslatableInterface
{
    use IdTrait;
    use TimestampableTrait;
    use PositionTrait;
    use EnabledTrait;
    use TranslatableTrait;

    #[ORM\Column(length: 20, unique: true)]
    private PageType $type = PageType::About;

    public function getType(): PageType
    {
        return $this->type;
    }

    public function setType(PageType $type): static
    {
        $this->type = $type;

        return $this;
    }
}
