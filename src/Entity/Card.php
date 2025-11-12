<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Trait\TimeStampableTrait;
use App\Repository\CardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CardRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Card
{
    use TimeStampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank]
    #[ORM\Column(type: Types::TEXT)]
    private string $frontContent;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private string $backContent;

    #[ORM\ManyToOne(inversedBy: 'cards')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Deck $deck;

    #[ORM\Column(options: ['defaults' => false])]
    private bool $star = false;

    /**
     * @var Collection<int, ReviewLog>
     */
    #[ORM\OneToMany(targetEntity: ReviewLog::class, mappedBy: 'card', cascade: ['persist', 'remove'])]
    private Collection $reviewLogs;

    #[ORM\OneToOne(mappedBy: 'card', cascade: ['persist', 'remove'])]
    private ?SM2State $sm2State = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $hint = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $example = null;

    #[ORM\Column(nullable: true, options: ['defaults' => false])]
    private ?bool $archived = false;

    #[Assert\Url]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $reference = null;

    public function __construct(
        string $frontContent,
        string $backContent,
        Deck $deck,
    ) {
        $this->frontContent = $frontContent;
        $this->backContent = $backContent;
        $this->deck = $deck;
        $this->reviewLogs = new ArrayCollection();
        $this->setCreatedAtValue();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFrontContent(): string
    {
        return $this->frontContent;
    }

    public function setFrontContent(string $frontContent): static
    {
        $this->frontContent = $frontContent;

        return $this;
    }

    public function getBackContent(): string
    {
        return $this->backContent;
    }

    public function setBackContent(string $backContent): static
    {
        $this->backContent = $backContent;

        return $this;
    }

    public function getDeck(): Deck
    {
        return $this->deck;
    }

    public function setDeck(Deck $deck): static
    {
        $this->deck = $deck;

        return $this;
    }

    public function isStar(): bool
    {
        return $this->star;
    }

    public function setStar(bool $star): static
    {
        $this->star = $star;

        return $this;
    }

    /**
     * @return Collection<int, ReviewLog>
     */
    public function getReviewLogs(): Collection
    {
        return $this->reviewLogs;
    }

    public function addReviewLog(ReviewLog $reviewLog): static
    {
        if (!$this->reviewLogs->contains($reviewLog)) {
            $this->reviewLogs->add($reviewLog);
            $reviewLog->setCard($this);
        }

        return $this;
    }

    public function removeReviewLog(ReviewLog $reviewLog): static
    {
        $this->reviewLogs->removeElement($reviewLog);

        return $this;
    }

    public function getSm2State(): ?SM2State
    {
        return $this->sm2State;
    }

    public function setSm2State(SM2State $sm2State): static
    {
        // set the owning side of the relation if necessary
        if ($sm2State->getCard() !== $this) {
            $sm2State->setCard($this);
        }

        $this->sm2State = $sm2State;

        return $this;
    }

    public function getHint(): ?string
    {
        return $this->hint;
    }

    public function setHint(?string $hint): static
    {
        $this->hint = $hint;

        return $this;
    }

    public function getExample(): ?string
    {
        return $this->example;
    }

    public function setExample(?string $example): static
    {
        $this->example = $example;

        return $this;
    }

    public function isArchived(): ?bool
    {
        return $this->archived;
    }

    public function setArchived(?bool $archived): static
    {
        $this->archived = $archived;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }
}
