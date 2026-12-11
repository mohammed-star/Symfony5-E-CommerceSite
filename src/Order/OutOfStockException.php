<?php

declare(strict_types=1);

namespace App\Order;

use App\Entity\Product;

final class OutOfStockException extends \RuntimeException
{
    public function __construct(public readonly Product $product)
    {
        parent::__construct(\sprintf('Le produit "%s" n\'est plus disponible en quantité suffisante.', $product->getName()));
    }
}
