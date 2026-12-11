<?php

declare(strict_types=1);

namespace App\Twig;

use App\Cart\CartService;
use App\Repository\CategoryRepository;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final class AppExtension
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CategoryRepository $categories,
    ) {
    }

    /** 2490 => "24,90 €" */
    #[AsTwigFilter('price')]
    public function formatPrice(int $cents): string
    {
        return number_format($cents / 100, 2, ',', "\u{202F}").' €';
    }

    #[AsTwigFunction('cart_count')]
    public function cartCount(): int
    {
        return $this->cart->count();
    }

    /** @return list<\App\Entity\Category> */
    #[AsTwigFunction('menu_categories')]
    public function menuCategories(): array
    {
        return $this->categories->findAllOrdered();
    }
}
