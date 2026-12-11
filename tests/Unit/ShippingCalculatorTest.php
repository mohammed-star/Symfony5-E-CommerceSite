<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Order\ShippingCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShippingCalculatorTest extends TestCase
{
    /** @return iterable<string, array{int, int}> */
    public static function subtotals(): iterable
    {
        yield 'panier vide' => [0, 0];
        yield 'petit panier' => [1200, 490];
        yield 'juste sous le seuil' => [4999, 490];
        yield 'pile au seuil' => [5000, 0];
        yield 'au-dessus du seuil' => [12000, 0];
    }

    #[DataProvider('subtotals')]
    public function testCalculate(int $subtotal, int $expected): void
    {
        self::assertSame($expected, (new ShippingCalculator())->calculate($subtotal));
    }

    public function testRemainingForFreeShipping(): void
    {
        $calculator = new ShippingCalculator();

        self::assertSame(1000, $calculator->remainingForFreeShipping(4000));
        self::assertSame(0, $calculator->remainingForFreeShipping(6000));
    }
}
