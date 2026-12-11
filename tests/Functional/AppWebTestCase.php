<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AppWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function loginAs(string $email = AppFixtures::CUSTOMER_EMAIL): User
    {
        $user = $this->em()->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertNotNull($user);
        $this->client->loginUser($user);

        return $user;
    }

    protected function product(string $slug): Product
    {
        $product = $this->em()->getRepository(Product::class)->findOneBy(['slug' => $slug]);
        self::assertNotNull($product, \sprintf('Produit "%s" introuvable dans les fixtures.', $slug));

        return $product;
    }

    protected function addToCart(Product $product, int $quantity = 1): void
    {
        $this->client->request('GET', '/produits/'.$product->getSlug());
        $this->client->submitForm('Ajouter au panier', ['quantity' => (string) $quantity]);
    }
}
