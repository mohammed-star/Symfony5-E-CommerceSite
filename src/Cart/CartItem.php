<?php

declare(strict_types=1);

namespace App\Cart;

use App\Entity\Product;

final readonly class CartItem
{
    public function __construct(
        public Product $product,
        public int $quantity,
    ) {
    }

    public function getTotal(): int
    {
        return $this->product->getPrice() * $this->quantity;
    }
}
