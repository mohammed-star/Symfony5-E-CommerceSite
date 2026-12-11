<?php

declare(strict_types=1);

namespace App\Payment;

final class PaymentGatewayFactory
{
    public function __construct(
        private readonly string $stripeSecretKey,
        private readonly StripePaymentGateway $stripe,
        private readonly FakePaymentGateway $fake,
    ) {
    }

    public function create(): PaymentGatewayInterface
    {
        return '' !== trim($this->stripeSecretKey) ? $this->stripe : $this->fake;
    }
}
