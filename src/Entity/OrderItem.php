<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OrderItemRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne de commande. Le nom et le prix sont copiés au moment de l'achat :
 * si le produit change de prix (ou est supprimé), l'historique reste juste.
 */
#[ORM\Entity(repositoryClass: OrderItemRepository::class)]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Order $order;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Product $product;

    #[ORM\Column(length: 120)]
    private string $productName;

    #[ORM\Column]
    private int $unitPrice;

    #[ORM\Column]
    private int $quantity;

    public function __construct(Order $order, Product $product, int $quantity)
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('La quantité doit être au moins de 1.');
        }

        $this->order = $order;
        $this->product = $product;
        $this->productName = $product->getName();
        $this->unitPrice = $product->getPrice();
        $this->quantity = $quantity;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getProduct(): ?Product
    {
        return $this->product;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getUnitPrice(): int
    {
        return $this->unitPrice;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getTotal(): int
    {
        return $this->unitPrice * $this->quantity;
    }
}
