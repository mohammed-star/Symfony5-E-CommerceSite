<?php

declare(strict_types=1);

namespace App\Order;

use App\Cart\CartItem;
use App\Entity\Order;
use App\Entity\User;

/** Transforme le contenu du panier en commande (non payée). */
final class OrderFactory
{
    public function __construct(private readonly ShippingCalculator $shippingCalculator)
    {
    }

    /**
     * @param list<CartItem> $items
     *
     * @throws OutOfStockException
     */
    public function create(User $customer, array $items, string $shippingAddress): Order
    {
        if ([] === $items) {
            throw new \InvalidArgumentException('Impossible de créer une commande vide.');
        }

        $subtotal = 0;
        foreach ($items as $item) {
            if ($item->quantity > $item->product->getStock()) {
                throw new OutOfStockException($item->product);
            }
            $subtotal += $item->getTotal();
        }

        $order = new Order($customer, $shippingAddress, $this->shippingCalculator->calculate($subtotal));
        foreach ($items as $item) {
            $order->addItem($item->product, $item->quantity);
        }

        return $order;
    }
}
