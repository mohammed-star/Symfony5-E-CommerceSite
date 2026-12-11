<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cart\CartService;
use App\Entity\Order;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Form\ShippingAddress;
use App\Form\ShippingAddressType;
use App\Order\OrderFactory;
use App\Order\OrderPaymentHandler;
use App\Order\OutOfStockException;
use App\Order\ShippingCalculator;
use App\Payment\PaymentGatewayInterface;
use App\Security\OrderVoter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commande')]
#[IsGranted('ROLE_USER')]
final class CheckoutController extends AbstractController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly EntityManagerInterface $entityManager,
        private readonly PaymentGatewayInterface $paymentGateway,
        private readonly OrderPaymentHandler $paymentHandler,
    ) {
    }

    #[Route('', name: 'app_checkout', methods: ['GET', 'POST'])]
    public function checkout(Request $request, #[CurrentUser] User $user, OrderFactory $orderFactory, ShippingCalculator $shipping): Response
    {
        if ($this->cart->isEmpty()) {
            $this->addFlash('info', 'Votre panier est vide.');

            return $this->redirectToRoute('app_catalog');
        }

        $address = new ShippingAddress();
        $address->fullName = $user->getFullName();
        $form = $this->createForm(ShippingAddressType::class, $address);
        $form->handleRequest($request);

        $items = $this->cart->getItems();

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $order = $orderFactory->create($user, $items, $address->format());
            } catch (OutOfStockException $e) {
                $this->addFlash('danger', $e->getMessage());

                return $this->redirectToRoute('app_cart');
            }

            $this->entityManager->persist($order);
            $this->entityManager->flush();

            return $this->redirectToRoute('app_checkout_pay', ['reference' => $order->getReference()]);
        }

        $subtotal = $this->cart->getTotal();

        return $this->render('checkout/index.html.twig', [
            'form' => $form,
            'items' => $items,
            'subtotal' => $subtotal,
            'shippingCost' => $shipping->calculate($subtotal),
        ]);
    }

    #[Route('/{reference}/paiement', name: 'app_checkout_pay', methods: ['GET'])]
    public function pay(#[MapEntity(mapping: ['reference' => 'reference'])] Order $order, LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted(OrderVoter::VIEW, $order);

        if (OrderStatus::Pending !== $order->getStatus()) {
            return $this->redirectToRoute('app_account_order', ['reference' => $order->getReference()]);
        }

        $urls = $this->callbackUrls($order);

        try {
            $paymentUrl = $this->paymentGateway->createPayment($order, $urls['success'], $urls['cancel']);
        } catch (\Throwable $e) {
            $logger->error('Création du paiement impossible : {message}', ['message' => $e->getMessage(), 'exception' => $e]);
            $this->addFlash('danger', 'Le service de paiement est momentanément indisponible. Réessayez dans quelques instants.');

            return $this->redirectToRoute('app_account_order', ['reference' => $order->getReference()]);
        }

        $this->entityManager->flush();

        return $this->redirect($paymentUrl);
    }

    /** Page de paiement simulé (uniquement quand Stripe n'est pas configuré). */
    #[Route('/{reference}/paiement-simule', name: 'app_checkout_fake_payment', methods: ['GET', 'POST'])]
    public function fakePayment(#[MapEntity(mapping: ['reference' => 'reference'])] Order $order, Request $request): Response
    {
        $this->denyAccessUnlessGranted(OrderVoter::VIEW, $order);

        if (!$this->paymentGateway->isSimulated()) {
            throw $this->createNotFoundException();
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('fake-pay-'.$order->getReference(), $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            if ($request->request->has('cancel')) {
                return $this->redirectToRoute('app_checkout_cancel', ['reference' => $order->getReference()]);
            }

            $this->paymentHandler->handlePaid($order);

            return $this->redirectToRoute('app_checkout_success', ['reference' => $order->getReference()]);
        }

        return $this->render('checkout/fake_payment.html.twig', ['order' => $order]);
    }

    #[Route('/{reference}/confirmation', name: 'app_checkout_success', methods: ['GET'])]
    public function success(#[MapEntity(mapping: ['reference' => 'reference'])] Order $order): Response
    {
        $this->denyAccessUnlessGranted(OrderVoter::VIEW, $order);

        // Retour de Stripe : on vérifie le paiement côté serveur, on ne fait jamais confiance à l'URL.
        if (!$order->isPaid() && OrderStatus::Pending === $order->getStatus() && $this->paymentGateway->isPaid($order)) {
            $this->paymentHandler->handlePaid($order);
        }

        if (!$order->isPaid()) {
            $this->addFlash('warning', 'Nous n\'avons pas encore reçu la confirmation de votre paiement.');

            return $this->redirectToRoute('app_account_order', ['reference' => $order->getReference()]);
        }

        $this->cart->clear();

        return $this->render('checkout/success.html.twig', ['order' => $order]);
    }

    #[Route('/{reference}/annulation', name: 'app_checkout_cancel', methods: ['GET'])]
    public function cancel(#[MapEntity(mapping: ['reference' => 'reference'])] Order $order): Response
    {
        $this->denyAccessUnlessGranted(OrderVoter::VIEW, $order);

        $this->addFlash('warning', 'Le paiement a été annulé. Votre panier a été conservé.');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/{reference}/abandonner', name: 'app_checkout_abandon', methods: ['POST'])]
    #[IsCsrfTokenValid(new \Symfony\Component\ExpressionLanguage\Expression('"abandon-" ~ args["order"].getReference()'), tokenKey: '_token')]
    public function abandon(#[MapEntity(mapping: ['reference' => 'reference'])] Order $order): Response
    {
        $this->denyAccessUnlessGranted(OrderVoter::VIEW, $order);

        if (OrderStatus::Pending === $order->getStatus()) {
            $order->setStatus(OrderStatus::Cancelled);
            $this->entityManager->flush();
            $this->addFlash('info', \sprintf('La commande %s a été annulée.', $order->getReference()));
        }

        return $this->redirectToRoute('app_account');
    }

    /** @return array{success: string, cancel: string} */
    private function callbackUrls(Order $order): array
    {
        $params = ['reference' => $order->getReference()];

        return [
            'success' => $this->generateUrl('app_checkout_success', $params, UrlGeneratorInterface::ABSOLUTE_URL),
            'cancel' => $this->generateUrl('app_checkout_cancel', $params, UrlGeneratorInterface::ABSOLUTE_URL),
        ];
    }
}
