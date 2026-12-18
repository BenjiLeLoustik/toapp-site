<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\IdTrait;
use App\Newsletter\Enum\DeliveryStatus;
use App\Repository\NewsletterDeliveryRepository;
use DateTimeImmutable;
use NeoPHP\Package\Orm\Mapping as ORM;

#[ORM\Entity(repository: NewsletterDeliveryRepository::class)]
#[ORM\Index(columns: ['newsletter', 'subscriber'], unique: true)]
#[ORM\Index(columns: ['newsletter', 'status'])]
class NewsletterDelivery
{
    use IdTrait;

    #[ORM\ManyToOne(Newsletter::class, nullable: false, onDelete: 'CASCADE')]
    private ?Newsletter $newsletter = null;

    #[ORM\ManyToOne(NewsletterSubscriber::class, onDelete: 'SET NULL')]
    private ?NewsletterSubscriber $subscriber = null;

    #[ORM\Column(length: 20)]
    private DeliveryStatus $status = DeliveryStatus::Pending;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $sentAt = null;

    public function getNewsletter(): ?Newsletter
    {
        return $this->newsletter;
    }

    public function setNewsletter(Newsletter $newsletter): static
    {
        $this->newsletter = $newsletter;

        return $this;
    }

    public function getSubscriber(): ?NewsletterSubscriber
    {
        return $this->subscriber;
    }

    public function setSubscriber(NewsletterSubscriber $subscriber): static
    {
        $this->subscriber = $subscriber;

        return $this;
    }

    public function getStatus(): DeliveryStatus
    {
        return $this->status;
    }

    public function setStatus(DeliveryStatus $status): static
    {
        $this->status = $status;
        $this->sentAt = $status === DeliveryStatus::Sent ? new DateTimeImmutable() : null;

        return $this;
    }

    public function getSentAt(): ?DateTimeImmutable
    {
        return $this->sentAt;
    }
}
