<?php

declare(strict_types=1);

namespace App\Cart;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Panier stocké en session sous la forme [idProduit => quantité].
 * Les quantités sont toujours plafonnées au stock disponible.
 */
class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProductRepository $productRepository,
    ) {
    }

    /** Ajoute un produit et renvoie la quantité finale dans le panier. */
    public function add(Product $product, int $quantity = 1): int
    {
        $cart = $this->getRaw();
        $current = $cart[$this->idOf($product)] ?? 0;

        return $this->setQuantity($product, $current + max(1, $quantity));
    }

    /** Fixe la quantité (0 = retirer) et renvoie la quantité réellement enregistrée. */
    public function setQuantity(Product $product, int $quantity): int
    {
        $cart = $this->getRaw();
        $id = $this->idOf($product);
        $quantity = min($quantity, $product->getStock());

        if ($quantity <= 0) {
            unset($cart[$id]);
            $quantity = 0;
        } else {
            $cart[$id] = $quantity;
        }

        $this->save($cart);

        return $quantity;
    }

    public function remove(Product $product): void
    {
        $this->setQuantity($product, 0);
    }

    public function clear(): void
    {
        $this->getSession()->remove(self::SESSION_KEY);
    }

    /** @return list<CartItem> */
    public function getItems(): array
    {
        $cart = $this->getRaw();
        $products = $this->productRepository->findByIds(array_keys($cart));

        $items = [];
        foreach ($cart as $id => $quantity) {
            // Produit supprimé entre-temps : on l'ignore.
            if (!isset($products[$id])) {
                continue;
            }
            $items[] = new CartItem($products[$id], $quantity);
        }

        return $items;
    }

    public function getTotal(): int
    {
        return array_sum(array_map(static fn (CartItem $item): int => $item->getTotal(), $this->getItems()));
    }

    public function count(): int
    {
        return array_sum($this->getRaw());
    }

    public function isEmpty(): bool
    {
        return [] === $this->getRaw();
    }

    /** @return array<int, int> */
    private function getRaw(): array
    {
        $cart = $this->getSession()->get(self::SESSION_KEY, []);

        return \is_array($cart) ? array_filter($cart, 'is_int') : [];
    }

    /** @param array<int, int> $cart */
    private function save(array $cart): void
    {
        $this->getSession()->set(self::SESSION_KEY, $cart);
    }

    private function idOf(Product $product): int
    {
        return $product->getId() ?? throw new \LogicException('Impossible d\'ajouter au panier un produit non enregistré.');
    }

    private function getSession(): SessionInterface
    {
        return $this->requestStack->getSession();
    }
}
