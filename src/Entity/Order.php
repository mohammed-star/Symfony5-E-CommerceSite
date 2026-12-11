<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\OrderStatus;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 32, unique: true)]
    private string $reference;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private User $customer;

    #[ORM\Column(enumType: OrderStatus::class, length: 20)]
    private OrderStatus $status = OrderStatus::Pending;

    #[ORM\Column(type: Types::TEXT)]
    private string $shippingAddress;

    /** Frais de port en centimes. */
    #[ORM\Column]
    private int $shippingCost = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $paymentSessionId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    /** @var Collection<int, OrderItem> */
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    public function __construct(User $customer, string $shippingAddress, int $shippingCost)
    {
        $this->customer = $customer;
        $this->shippingAddress = $shippingAddress;
        $this->shippingCost = $shippingCost;
        $this->createdAt = new \DateTimeImmutable();
        $this->reference = 'CMD-'.strtoupper(bin2hex(random_bytes(5)));
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getCustomer(): User
    {
        return $this->customer;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function setStatus(OrderStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isPaid(): bool
    {
        return null !== $this->paidAt;
    }

    public function markAsPaid(): void
    {
        if (OrderStatus::Pending !== $this->status) {
            throw new \LogicException(\sprintf('La commande %s ne peut pas être payée (statut : %s).', $this->reference, $this->status->label()));
        }

        $this->status = OrderStatus::Paid;
        $this->paidAt = new \DateTimeImmutable();
    }

    public function getShippingAddress(): string
    {
        return $this->shippingAddress;
    }

    public function getShippingCost(): int
    {
        return $this->shippingCost;
    }

    public function getPaymentSessionId(): ?string
    {
        return $this->paymentSessionId;
    }

    public function setPaymentSessionId(?string $paymentSessionId): static
    {
        $this->paymentSessionId = $paymentSessionId;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    /** @return Collection<int, OrderItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(Product $product, int $quantity): OrderItem
    {
        $item = new OrderItem($this, $product, $quantity);
        $this->items->add($item);

        return $item;
    }

    public function getItemsTotal(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item->getTotal();
        }

        return $total;
    }

    public function getTotal(): int
    {
        return $this->getItemsTotal() + $this->shippingCost;
    }

    public function getQuantity(): int
    {
        $quantity = 0;
        foreach ($this->items as $item) {
            $quantity += $item->getQuantity();
        }

        return $quantity;
    }

    public function __toString(): string
    {
        return $this->reference;
    }
}
