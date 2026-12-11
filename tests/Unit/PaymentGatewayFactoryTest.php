<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Payment\FakePaymentGateway;
use App\Payment\PaymentGatewayFactory;
use App\Payment\StripePaymentGateway;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class PaymentGatewayFactoryTest extends TestCase
{
    public function testUsesSimulatedGatewayWithoutStripeKey(): void
    {
        self::assertInstanceOf(FakePaymentGateway::class, $this->factory('')->create());
        self::assertInstanceOf(FakePaymentGateway::class, $this->factory('   ')->create());
    }

    public function testUsesStripeWhenKeyIsConfigured(): void
    {
        $gateway = $this->factory('sk_test_123')->create();

        self::assertInstanceOf(StripePaymentGateway::class, $gateway);
        self::assertFalse($gateway->isSimulated());
    }

    private function factory(string $key): PaymentGatewayFactory
    {
        return new PaymentGatewayFactory(
            $key,
            new StripePaymentGateway($key),
            new FakePaymentGateway($this->createStub(UrlGeneratorInterface::class)),
        );
    }
}
