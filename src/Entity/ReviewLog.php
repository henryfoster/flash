<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReviewLogRepository;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReviewLogRepository::class)]
class ReviewLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reviewLogs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Card $card;

    #[ORM\Column(length: 255)]
    private string $algorithm;

    #[ORM\Column]
    private int $rating;

    #[ORM\Column]
    private int $reviewTime = 0;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private DateTimeInterface $reviewedAt;

    public function __construct(
        Card $card,
        string $algorithm,
        int $rating,
        DateTimeInterface $reviewedAt,
    ) {
        $this->card = $card;
        $this->algorithm = $algorithm;
        $this->rating = $rating;
        $this->reviewedAt = $reviewedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCard(): Card
    {
        return $this->card;
    }

    public function setCard(Card $card): static
    {
        $this->card = $card;

        return $this;
    }

    public function getAlgorithm(): string
    {
        return $this->algorithm;
    }

    public function setAlgorithm(string $algorithm): static
    {
        $this->algorithm = $algorithm;

        return $this;
    }

    public function getRating(): int
    {
        return $this->rating;
    }

    public function setRating(int $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getReviewTime(): int
    {
        return $this->reviewTime;
    }

    public function setReviewTime(int $reviewTime): static
    {
        $this->reviewTime = $reviewTime;

        return $this;
    }

    public function getReviewedAt(): DateTimeInterface
    {
        return $this->reviewedAt;
    }

    public function setReviewedAt(DateTimeInterface $reviewedAt): static
    {
        $this->reviewedAt = $reviewedAt;

        return $this;
    }
}
