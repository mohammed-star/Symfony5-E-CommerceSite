<?php

declare(strict_types=1);

namespace App\Controller;

use App\Order\OrderPaymentHandler;
use App\Repository\OrderRepository;
use Psr\Log\LoggerInterface;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Webhook Stripe : confirme le paiement même si le client ferme
 * son navigateur avant d'être redirigé vers la boutique.
 */
final class StripeWebhookController
{
    public function __construct(
        #[Autowire('%env(default::STRIPE_WEBHOOK_SECRET)%')]
        private readonly ?string $webhookSecret,
        private readonly OrderRepository $orders,
        private readonly OrderPaymentHandler $paymentHandler,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/paiement/stripe/webhook', name: 'app_stripe_webhook', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        if (null === $this->webhookSecret || '' === $this->webhookSecret) {
            return new Response('Webhook non configuré', Response::HTTP_NOT_FOUND);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->headers->get('Stripe-Signature'),
                $this->webhookSecret,
            );
        } catch (SignatureVerificationException|\UnexpectedValueException) {
            return new Response('Signature invalide', Response::HTTP_BAD_REQUEST);
        }

        if ('checkout.session.completed' === $event->type) {
            $session = $event->data->object;
            \assert($session instanceof Session);

            $order = $this->orders->findOneBy(['paymentSessionId' => $session->id]);
            if (null !== $order && 'paid' === $session->payment_status) {
                $this->paymentHandler->handlePaid($order);
                $this->logger->info('Commande {reference} payée via webhook Stripe.', ['reference' => $order->getReference()]);
            }
        }

        return new Response('ok');
    }
}
