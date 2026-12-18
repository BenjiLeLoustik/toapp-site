<?php

namespace App\Entity\Trait;

use App\Helper\StringHelper;
use NeoPHP\Package\Orm\Event\LifecycleEvent;
use NeoPHP\Package\Orm\Mapping as ORM;
use NeoPHP\Package\Orm\Metadata\MetadataFactory;

trait SlugTrait
{
    #[ORM\Column(length: 150)]
    private string $slug = '';

    abstract protected function getSlugSource(): ?string;

    protected function getSlugScope(): array
    {
        return [];
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = StringHelper::slug($slug);

        return $this;
    }

    #[ORM\PrePersist]
    private function generateSlugOnPersist(LifecycleEvent $event): void
    {
        $this->generateSlug($event);
    }

    #[ORM\PreUpdate]
    private function generateSlugOnUpdate(LifecycleEvent $event): void
    {
        $this->generateSlug($event);
    }

    private function generateSlug(LifecycleEvent $event): void
    {
        $base = $this->slug !== '' ? $this->slug : StringHelper::slug($this->getSlugSource());

        if ($base === '') {
            $base = StringHelper::token(4);
        }

        $base = rtrim(substr($base, 0, 140), '-');
        $repository = $event->getOrm()->getRepository(MetadataFactory::getRealClass(static::class));
        $slug = $base;
        $suffix = 2;

        while (($found = $repository->findOneBy(['slug' => $slug] + $this->getSlugScope())) !== null && $found !== $this) {
            $slug = $base . '-' . $suffix++;
        }

        $this->slug = $slug;
    }
}