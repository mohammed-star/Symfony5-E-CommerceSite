<?php

declare(strict_types=1);

namespace App\Order;

final class ShippingCalculator
{
    /** Livraison offerte à partir de 50 €. */
    public const FREE_SHIPPING_THRESHOLD = 5000;
    public const STANDARD_COST = 490;

    public function calculate(int $subtotal): int
    {
        if ($subtotal <= 0 || $subtotal >= self::FREE_SHIPPING_THRESHOLD) {
            return 0;
        }

        return self::STANDARD_COST;
    }

    /** Montant restant pour obtenir la livraison gratuite (0 si déjà atteinte). */
    public function remainingForFreeShipping(int $subtotal): int
    {
        return max(0, self::FREE_SHIPPING_THRESHOLD - $subtotal);
    }
}
