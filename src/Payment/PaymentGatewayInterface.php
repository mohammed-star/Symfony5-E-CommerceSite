<?php

declare(strict_types=1);

namespace App\Payment;

use App\Entity\Order;

interface PaymentGatewayInterface
{
    /** Prépare le paiement et renvoie l'URL vers laquelle rediriger le client. */
    public function createPayment(Order $order, string $successUrl, string $cancelUrl): string;

    /** Vérifie auprès du prestataire que la commande est réellement payée. */
    public function isPaid(Order $order): bool;

    public function isSimulated(): bool;
}
