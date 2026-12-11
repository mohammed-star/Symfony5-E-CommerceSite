<?php

declare(strict_types=1);

namespace App\Payment;

use App\Entity\Order;
use Stripe\StripeClient;

/** Paiement via Stripe Checkout (page de paiement hébergée par Stripe). */
final class StripePaymentGateway implements PaymentGatewayInterface
{
    private ?StripeClient $client = null;

    public function __construct(private readonly string $secretKey)
    {
    }

    public function createPayment(Order $order, string $successUrl, string $cancelUrl): string
    {
        $lineItems = [];
        foreach ($order->getItems() as $item) {
            $lineItems[] = [
                'quantity' => $item->getQuantity(),
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => $item->getUnitPrice(),
                    'product_data' => ['name' => $item->getProductName()],
                ],
            ];
        }

        if ($order->getShippingCost() > 0) {
            $lineItems[] = [
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'eur',
                    'unit_amount' => $order->getShippingCost(),
                    'product_data' => ['name' => 'Livraison'],
                ],
            ];
        }

        $session = $this->getClient()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $order->getCustomer()->getEmail(),
            'line_items' => $lineItems,
            'metadata' => ['order_reference' => $order->getReference()],
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]);

        $order->setPaymentSessionId($session->id);

        return (string) $session->url;
    }

    public function isPaid(Order $order): bool
    {
        $sessionId = $order->getPaymentSessionId();
        if (null === $sessionId) {
            return false;
        }

        return 'paid' === $this->getClient()->checkout->sessions->retrieve($sessionId)->payment_status;
    }

    public function isSimulated(): bool
    {
        return false;
    }

    private function getClient(): StripeClient
    {
        return $this->client ??= new StripeClient($this->secretKey);
    }
}
