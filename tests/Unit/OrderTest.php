<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Cart\CartItem;
use App\Entity\Order;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Order\OrderFactory;
use App\Order\OutOfStockException;
use App\Order\ShippingCalculator;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    use ProductFactoryTrait;

    private OrderFactory $factory;
    private User $customer;

    protected function setUp(): void
    {
        $this->factory = new OrderFactory(new ShippingCalculator());
        $this->customer = (new User())->setEmail('test@exemple.be')->setFirstname('Test')->setLastname('Client');
    }

    public function testOrderTotalsIncludeShipping(): void
    {
        $order = $this->factory->create($this->customer, [
            new CartItem($this->createProduct(1500), 2),
            new CartItem($this->createProduct(990), 1),
        ], 'Adresse');

        self::assertSame(3990, $order->getItemsTotal());
        self::assertSame(ShippingCalculator::STANDARD_COST, $order->getShippingCost());
        self::assertSame(3990 + ShippingCalculator::STANDARD_COST, $order->getTotal());
        self::assertSame(3, $order->getQuantity());
        self::assertSame(OrderStatus::Pending, $order->getStatus());
        self::assertMatchesRegularExpression('/^CMD-[0-9A-F]{10}$/', $order->getReference());
    }

    public function testFreeShippingAboveThreshold(): void
    {
        $order = $this->factory->create($this->customer, [new CartItem($this->createProduct(6000), 1)], 'Adresse');

        self::assertSame(0, $order->getShippingCost());
        self::assertSame(6000, $order->getTotal());
    }

    public function testOrderItemKeepsPriceAtPurchaseTime(): void
    {
        $product = $this->createProduct(2000, name: 'Bonnet');
        $order = $this->factory->create($this->customer, [new CartItem($product, 1)], 'Adresse');

        $product->setPrice(9900)->setName('Bonnet (nouveau nom)');

        $item = $order->getItems()->first();
        self::assertNotFalse($item);
        self::assertSame(2000, $item->getUnitPrice());
        self::assertSame('Bonnet', $item->getProductName());
    }

    public function testCannotOrderMoreThanStock(): void
    {
        $this->expectException(OutOfStockException::class);

        $this->factory->create($this->customer, [new CartItem($this->createProduct(1000, stock: 1), 2)], 'Adresse');
    }

    public function testCannotCreateEmptyOrder(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->factory->create($this->customer, [], 'Adresse');
    }

    public function testOrderCanOnlyBePaidOnce(): void
    {
        $order = new Order($this->customer, 'Adresse', 0);
        $order->markAsPaid();

        self::assertTrue($order->isPaid());
        self::assertSame(OrderStatus::Paid, $order->getStatus());

        $this->expectException(\LogicException::class);
        $order->markAsPaid();
    }
}
