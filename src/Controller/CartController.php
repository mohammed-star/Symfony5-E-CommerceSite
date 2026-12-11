<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cart\CartService;
use App\Entity\Product;
use App\Order\ShippingCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/panier')]
final class CartController extends AbstractController
{
    public function __construct(private readonly CartService $cart)
    {
    }

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function index(ShippingCalculator $shipping): Response
    {
        $subtotal = $this->cart->getTotal();

        return $this->render('cart/index.html.twig', [
            'items' => $this->cart->getItems(),
            'subtotal' => $subtotal,
            'shippingCost' => $shipping->calculate($subtotal),
            'remainingForFreeShipping' => $shipping->remainingForFreeShipping($subtotal),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', methods: ['POST'])]
    #[IsCsrfTokenValid('cart', tokenKey: '_token')]
    public function add(Product $product, Request $request): Response
    {
        if (!$product->isInStock()) {
            $this->addFlash('danger', \sprintf('« %s » est en rupture de stock.', $product->getName()));

            return $this->redirectToRoute('app_product', ['slug' => $product->getSlug()]);
        }

        $requested = max(1, $request->request->getInt('quantity', 1));
        $before = $this->cart->count();
        $this->cart->add($product, $requested);

        if ($this->cart->count() - $before < $requested) {
            $this->addFlash('warning', \sprintf('Quantité limitée au stock disponible (%d).', $product->getStock()));
        } else {
            $this->addFlash('success', \sprintf('« %s » a été ajouté à votre panier.', $product->getName()));
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/modifier/{id}', name: 'app_cart_update', methods: ['POST'])]
    #[IsCsrfTokenValid('cart', tokenKey: '_token')]
    public function update(Product $product, Request $request): Response
    {
        $quantity = $request->request->getInt('quantity');
        $saved = $this->cart->setQuantity($product, $quantity);

        if ($saved < $quantity) {
            $this->addFlash('warning', \sprintf('Quantité limitée au stock disponible (%d).', $product->getStock()));
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/retirer/{id}', name: 'app_cart_remove', methods: ['POST'])]
    #[IsCsrfTokenValid('cart', tokenKey: '_token')]
    public function remove(Product $product): Response
    {
        $this->cart->remove($product);
        $this->addFlash('info', \sprintf('« %s » a été retiré du panier.', $product->getName()));

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/vider', name: 'app_cart_clear', methods: ['POST'])]
    #[IsCsrfTokenValid('cart', tokenKey: '_token')]
    public function clear(): Response
    {
        $this->cart->clear();

        return $this->redirectToRoute('app_cart');
    }
}
