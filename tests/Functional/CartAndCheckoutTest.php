<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\Order;
use App\Entity\Product;
use App\Enum\OrderStatus;

final class CartAndCheckoutTest extends AppWebTestCase
{
    public function testAddToCartUpdatesTotalAndBadge(): void
    {
        $this->addToCart($this->product('mariniere-en-coton-bio'), 2);

        self::assertResponseRedirects('/panier');
        $this->client->followRedirect();
        self::assertSelectorTextContains('[data-test=cart-count]', '2');
        self::assertSelectorTextContains('[data-test=cart-total]', '118,00');
    }

    public function testShippingIsChargedBelowThreshold(): void
    {
        $this->addToCart($this->product('miel-de-lavande'));
        $this->client->followRedirect();

        // 14,90 € + 4,90 € de livraison
        self::assertSelectorTextContains('[data-test=cart-total]', '19,80');
        self::assertSelectorTextContains('body', 'pour la livraison offerte');
    }

    public function testQuantityIsCappedToStock(): void
    {
        $this->addToCart($this->product('montre-automatique'), 10);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.alert-warning', 'stock disponible (2)');
        self::assertSelectorTextContains('[data-test=cart-count]', '2');
    }

    public function testAddToCartRequiresValidCsrfToken(): void
    {
        $product = $this->product('mariniere-en-coton-bio');
        $this->client->request('POST', '/panier/ajouter/'.$product->getId(), ['_token' => 'invalide', 'quantity' => 1]);

        // Jeton invalide : la requête est rejetée (InvalidCsrfTokenException) et rien n'est ajouté.
        self::assertResponseRedirects('/connexion');
        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('main', 'Votre panier est vide');
    }

    public function testRemoveFromCart(): void
    {
        $this->addToCart($this->product('miel-de-lavande'));
        $crawler = $this->client->followRedirect();

        $this->client->submit($crawler->filter('button[aria-label^="Retirer"]')->form());
        $this->client->followRedirect();

        self::assertSelectorTextContains('main', 'Votre panier est vide');
    }

    public function testCheckoutRequiresLogin(): void
    {
        $this->addToCart($this->product('miel-de-lavande'));
        $this->client->request('GET', '/commande');

        self::assertResponseRedirects('/connexion');
    }

    public function testFullCheckoutWithSimulatedPayment(): void
    {
        $this->loginAs();
        $shirt = $this->product('mariniere-en-coton-bio');
        $candle = $this->product('bougie-parfumee-figuier');
        $shirtStock = $shirt->getStock();
        $candleStock = $candle->getStock();

        $this->addToCart($shirt, 2);
        $this->addToCart($candle, 1);

        // 1. Adresse de livraison
        $this->client->request('GET', '/commande');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Payer 150,00 €', [
            'shipping_address[street]' => 'Rue de la Station 12',
            'shipping_address[postalCode]' => '7000',
            'shipping_address[city]' => 'Mons',
            'shipping_address[country]' => 'BE',
        ]);

        // 2. Commande créée, en attente de paiement
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Paiement');

        $order = $this->em()->getRepository(Order::class)->findOneBy([], ['id' => 'DESC']);
        self::assertNotNull($order);
        self::assertSame(OrderStatus::Pending, $order->getStatus());
        self::assertSame(15000, $order->getTotal());
        self::assertStringContainsString('7000 Mons', $order->getShippingAddress());

        // 3. Paiement simulé
        $this->client->submitForm('Confirmer le paiement');
        self::assertEmailCount(1);
        self::assertResponseRedirects('/commande/'.$order->getReference().'/confirmation');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Merci Lucas');

        // 4. Commande payée, stock décrémenté, panier vidé
        $this->em()->clear();
        $order = $this->em()->getRepository(Order::class)->find($order->getId());
        self::assertNotNull($order);
        self::assertSame(OrderStatus::Paid, $order->getStatus());
        self::assertNotNull($order->getPaidAt());
        self::assertSame($shirtStock - 2, $this->em()->find(Product::class, $shirt->getId())?->getStock());
        self::assertSame($candleStock - 1, $this->em()->find(Product::class, $candle->getId())?->getStock());

        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('main', 'Votre panier est vide');

        // 5. Visible dans l'espace client
        $this->client->request('GET', '/compte');
        self::assertSelectorTextContains('main', $order->getReference());
    }

    public function testPaymentPageIsNotReplayable(): void
    {
        $this->loginAs();
        $order = $this->em()->getRepository(Order::class)->findOneBy(['status' => OrderStatus::Paid]);
        self::assertNotNull($order);

        // Une commande déjà payée ne peut pas repasser par le paiement.
        $this->client->request('GET', '/commande/'.$order->getReference().'/paiement');
        self::assertResponseRedirects();
    }

    public function testCustomerCannotSeeSomeoneElsesOrder(): void
    {
        $customer = $this->loginAs();
        $other = $this->em()->createQueryBuilder()
            ->select('o')->from(Order::class, 'o')
            ->andWhere('o.customer != :me')->setParameter('me', $customer)
            ->setMaxResults(1)->getQuery()->getOneOrNullResult();
        self::assertInstanceOf(Order::class, $other);

        $this->client->request('GET', '/compte/commandes/'.$other->getReference());
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/commande/'.$other->getReference().'/paiement-simule');
        self::assertResponseStatusCodeSame(403);
    }

    public function testCustomerSeesOwnOrders(): void
    {
        $this->loginAs(AppFixtures::CUSTOMER_EMAIL);
        $crawler = $this->client->request('GET', '/compte');

        self::assertResponseIsSuccessful();
        self::assertCount(3, $crawler->filter('[data-test=order-row]'));
    }

    public function testStripeWebhookIsDisabledWithoutSecret(): void
    {
        $this->client->request('POST', '/paiement/stripe/webhook', [], [], [], '{}');

        self::assertResponseStatusCodeSame(404);
    }
}
