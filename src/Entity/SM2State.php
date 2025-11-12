<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SM2StateRepository;
use DateTime;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SM2StateRepository::class)]
class SM2State
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'sm2State', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Card $card;

    #[ORM\Column]
    private int $intervalInMinutes = 0;

    #[ORM\Column]
    private int $repetitions = 0;

    #[ORM\Column]
    private float $easeFactor = 2.5;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?DateTimeInterface $nextReviewDate = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?DateTimeInterface $previousReviewDate = null;

    public function __construct(Card $card)
    {
        $this->card = $card;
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

    public function getIntervalInMinutes(): int
    {
        return $this->intervalInMinutes;
    }

    public function setIntervalInMinutes(int $intervalInMinutes): static
    {
        $this->intervalInMinutes = $intervalInMinutes;

        return $this;
    }

    public function getRepetitions(): int
    {
        return $this->repetitions;
    }

    public function setRepetitions(int $repetitions): static
    {
        $this->repetitions = $repetitions;

        return $this;
    }

    public function getEaseFactor(): float
    {
        return $this->easeFactor;
    }

    public function setEaseFactor(float $easeFactor): static
    {
        $this->easeFactor = $easeFactor;

        return $this;
    }

    public function getNextReviewDate(): ?DateTimeInterface
    {
        return $this->nextReviewDate;
    }

    public function setNextReviewDate(?DateTimeInterface $nextReviewDate): static
    {
        $this->nextReviewDate = $nextReviewDate;

        return $this;
    }

    public function getPreviousReviewDate(): ?DateTimeInterface
    {
        return $this->previousReviewDate;
    }

    public function setPreviousReviewDate(?DateTimeInterface $previousReviewDate): static
    {
        $this->previousReviewDate = $previousReviewDate;

        return $this;
    }

    public function update(
        int $repetitions,
        float $easeFactor,
        int $intervalMinutes,
        DateTime $nextReviewDate,
    ): void {
        $this->setRepetitions($repetitions);
        $this->setEaseFactor($easeFactor);
        $this->setIntervalInMinutes($intervalMinutes);
        $this->setPreviousReviewDate(new DateTime());
        $this->setNextReviewDate($nextReviewDate);
    }
}
