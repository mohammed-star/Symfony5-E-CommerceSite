<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Cart\CartService;
use App\Entity\Product;
use App\Repository\ProductRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class CartServiceTest extends TestCase
{
    use ProductFactoryTrait;

    /** @var array<int, Product> */
    private array $catalog = [];
    private CartService $cart;

    protected function setUp(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $repository = $this->createStub(ProductRepository::class);
        $repository->method('findByIds')->willReturnCallback(
            fn (array $ids): array => array_intersect_key($this->catalog, array_flip($ids)),
        );

        $this->cart = new CartService($requestStack, $repository);
    }

    public function testNewCartIsEmpty(): void
    {
        self::assertTrue($this->cart->isEmpty());
        self::assertSame(0, $this->cart->count());
        self::assertSame(0, $this->cart->getTotal());
    }

    public function testAddAccumulatesQuantitiesAndComputesTotal(): void
    {
        $shirt = $this->register($this->createProduct(5900));
        $candle = $this->register($this->createProduct(3200));

        $this->cart->add($shirt);
        $this->cart->add($shirt, 2);
        $this->cart->add($candle);

        self::assertSame(4, $this->cart->count());
        self::assertSame(3 * 5900 + 3200, $this->cart->getTotal());
        self::assertCount(2, $this->cart->getItems());
    }

    public function testQuantityIsCappedByStock(): void
    {
        $watch = $this->register($this->createProduct(34900, stock: 2));

        self::assertSame(2, $this->cart->add($watch, 5));
        self::assertSame(2, $this->cart->add($watch));
        self::assertSame(2, $this->cart->count());
    }

    public function testSetQuantityToZeroRemovesProduct(): void
    {
        $product = $this->register($this->createProduct(1000));
        $this->cart->add($product, 3);

        $this->cart->setQuantity($product, 0);

        self::assertTrue($this->cart->isEmpty());
    }

    public function testRemoveAndClear(): void
    {
        $a = $this->register($this->createProduct(1000));
        $b = $this->register($this->createProduct(2000));
        $this->cart->add($a);
        $this->cart->add($b);

        $this->cart->remove($a);
        self::assertSame(2000, $this->cart->getTotal());

        $this->cart->clear();
        self::assertTrue($this->cart->isEmpty());
    }

    public function testProductsDeletedFromCatalogAreIgnored(): void
    {
        $product = $this->register($this->createProduct(1000));
        $this->cart->add($product);

        $this->catalog = [];

        self::assertSame([], $this->cart->getItems());
        self::assertSame(0, $this->cart->getTotal());
    }

    private function register(Product $product): Product
    {
        $this->catalog[(int) $product->getId()] = $product;

        return $product;
    }
}
