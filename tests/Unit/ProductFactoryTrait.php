<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Category;
use App\Entity\Product;

trait ProductFactoryTrait
{
    private static int $nextId = 1;

    private function createProduct(int $price, int $stock = 10, string $name = 'Produit'): Product
    {
        $product = (new Product())
            ->setName($name)
            ->setSlug('produit-'.self::$nextId)
            ->setPrice($price)
            ->setStock($stock)
            ->setCategory((new Category())->setName('Test')->setSlug('test'));

        // L'id est normalement attribué par Doctrine.
        (new \ReflectionProperty(Product::class, 'id'))->setValue($product, self::$nextId++);

        return $product;
    }
}
