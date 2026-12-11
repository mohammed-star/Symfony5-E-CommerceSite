<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class CatalogTest extends AppWebTestCase
{
    public function testHomepageShowsFeaturedProducts(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'fabriqués en France');
        self::assertGreaterThan(0, $crawler->filter('[data-test=product-card]')->count());
    }

    public function testCatalogIsPaginated(): void
    {
        $crawler = $this->client->request('GET', '/produits');

        self::assertResponseIsSuccessful();
        self::assertCount(12, $crawler->filter('[data-test=product-card]'));
        self::assertSelectorExists('.pagination');
    }

    public function testFilterByCategory(): void
    {
        $crawler = $this->client->request('GET', '/produits?categorie=chaussures');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Chaussures');
        self::assertCount(4, $crawler->filter('[data-test=product-card]'));
    }

    public function testUnknownCategoryReturns404(): void
    {
        $this->client->request('GET', '/produits?categorie=nexiste-pas');

        self::assertResponseStatusCodeSame(404);
    }

    public function testSearchIsCaseInsensitive(): void
    {
        $crawler = $this->client->request('GET', '/produits?q=LAINE');

        self::assertResponseIsSuccessful();
        $names = $crawler->filter('[data-test=product-card] h3')->each(static fn ($node): string => $node->text());
        self::assertNotEmpty($names);
        foreach ($crawler->filter('[data-test=product-card]') as $card) {
            self::assertStringContainsStringIgnoringCase('laine', $card->textContent);
        }
    }

    public function testSortByPriceAscending(): void
    {
        $crawler = $this->client->request('GET', '/produits?tri=price_asc');

        $prices = $crawler->filter('[data-test=product-card] .price')->each(
            static fn ($node): float => (float) str_replace([' ', "\u{202F}", '€', ','], ['', '', '', '.'], $node->text()),
        );
        $sorted = $prices;
        sort($sorted);
        self::assertSame($sorted, $prices);
    }

    public function testProductPage(): void
    {
        $this->client->request('GET', '/produits/mariniere-en-coton-bio');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Marinière en coton bio');
        self::assertSelectorTextContains('.price', '59,00');
    }

    public function testOutOfStockProductCannotBeAdded(): void
    {
        $this->client->request('GET', '/produits/portefeuille-en-cuir');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('button[disabled]');
        self::assertSelectorNotExists('form[action*="/panier/ajouter"]');
    }

    public function testUnknownProductReturns404(): void
    {
        $this->client->request('GET', '/produits/nexiste-pas');

        self::assertResponseStatusCodeSame(404);
    }
}
