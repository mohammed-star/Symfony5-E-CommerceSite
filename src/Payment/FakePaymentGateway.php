<?php

declare(strict_types=1);

namespace App\Payment;

use App\Entity\Order;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Paiement simulé, utilisé quand STRIPE_SECRET_KEY est vide :
 * la démo fonctionne de bout en bout sans compte Stripe.
 */
final class FakePaymentGateway implements PaymentGatewayInterface
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function createPayment(Order $order, string $successUrl, string $cancelUrl): string
    {
        $order->setPaymentSessionId('fake_'.$order->getReference());

        return $this->urlGenerator->generate('app_checkout_fake_payment', ['reference' => $order->getReference()]);
    }

    public function isPaid(Order $order): bool
    {
        // Le paiement simulé est validé directement par CheckoutController::fakePayment().
        return $order->isPaid();
    }

    public function isSimulated(): bool
    {
        return true;
    }
}
