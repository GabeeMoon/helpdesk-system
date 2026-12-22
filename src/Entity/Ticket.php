<?php

namespace App\Entity;

use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use App\Repository\TicketRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TicketRepository::class)]
#[ORM\Table(name: 'tickets')]
#[ORM\Index(name: 'idx_tickets_status', columns: ['status'])]
#[ORM\Index(name: 'idx_tickets_priority', columns: ['priority'])]
#[ORM\Index(name: 'idx_tickets_due_at', columns: ['due_at'])]
#[ORM\Index(name: 'idx_tickets_updated_at', columns: ['updated_at'])]
#[ORM\HasLifecycleCallbacks]
class Ticket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'O assunto é obrigatório.')]
    #[Assert\Length(min: 3, max: 255)]
    #[Groups(['ticket:read'])]
    private string $subject = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'A descrição é obrigatória.')]
    #[Groups(['ticket:read'])]
    private string $description = '';

    #[ORM\Column(length: 30, enumType: TicketStatus::class)]
    #[Groups(['ticket:read'])]
    private TicketStatus $status = TicketStatus::CREATED;

    #[ORM\Column(length: 20, enumType: TicketPriority::class)]
    #[Groups(['ticket:read'])]
    private TicketPriority $priority = TicketPriority::MEDIUM;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['ticket:read'])]
    private ?Category $category = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['ticket:read'])]
    private User $creator;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['ticket:read'])]
    private ?User $assignee = null;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'ticket_coparticipants')]
    #[Groups(['ticket:detail'])]
    private Collection $coparticipants;

    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'ticket', cascade: ['remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $messages;

    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private \DateTimeImmutable $dueAt;

    #[ORM\Column(nullable: true)]
    #[Groups(['ticket:read'])]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $slaNotifiedAt = null;

    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->dueAt = $now->modify('+' . $this->priority->slaHours() . ' hours');
        $this->coparticipants = new ArrayCollection();
        $this->messages = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): static
    {
        $this->subject = trim($subject);

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);

        return $this;
    }

    public function getStatus(): TicketStatus
    {
        return $this->status;
    }

    public function setStatus(TicketStatus $status): static
    {
        $this->status = $status;
        if ($status->isClosed()) {
            $this->resolvedAt ??= new \DateTimeImmutable();
        } else {
            $this->resolvedAt = null;
        }

        return $this;
    }

    public function getPriority(): TicketPriority
    {
        return $this->priority;
    }

    public function setPriority(TicketPriority $priority): static
    {
        $this->priority = $priority;
        $this->recomputeDueAt();

        return $this;
    }

    public function recomputeDueAt(): void
    {
        $this->dueAt = $this->createdAt->modify('+' . $this->priority->slaHours() . ' hours');
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getCreator(): User
    {
        return $this->creator;
    }

    public function setCreator(User $creator): static
    {
        $this->creator = $creator;

        return $this;
    }

    public function getAssignee(): ?User
    {
        return $this->assignee;
    }

    public function setAssignee(?User $assignee): static
    {
        $this->assignee = $assignee;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getCoparticipants(): Collection
    {
        return $this->coparticipants;
    }

    public function addCoparticipant(User $user): static
    {
        if (!$this->coparticipants->contains($user)) {
            $this->coparticipants->add($user);
        }

        return $this;
    }

    public function removeCoparticipant(User $user): static
    {
        $this->coparticipants->removeElement($user);

        return $this;
    }

    public function hasCoparticipant(User $user): bool
    {
        return $this->coparticipants->contains($user);
    }

    /**
     * @return Collection<int, Message>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function getDueAt(): \DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function setDueAt(\DateTimeImmutable $dueAt): static
    {
        $this->dueAt = $dueAt;

        return $this;
    }

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function setResolvedAt(?\DateTimeImmutable $resolvedAt): static
    {
        $this->resolvedAt = $resolvedAt;

        return $this;
    }

    public function getSlaNotifiedAt(): ?\DateTimeImmutable
    {
        return $this->slaNotifiedAt;
    }

    public function setSlaNotifiedAt(?\DateTimeImmutable $slaNotifiedAt): static
    {
        $this->slaNotifiedAt = $slaNotifiedAt;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        $this->recomputeDueAt();

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[Groups(['ticket:read'])]
    public function isOverdue(?\DateTimeImmutable $now = null): bool
    {
        if ($this->status->isClosed()) {
            return false;
        }

        return ($now ?? new \DateTimeImmutable()) > $this->dueAt;
    }
}
