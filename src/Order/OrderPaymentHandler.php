<?php

declare(strict_types=1);

namespace App\Order;

use App\Entity\Order;
use App\Mailer\ShopMailer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Point d'entrée unique quand un paiement est confirmé
 * (retour Stripe, webhook Stripe ou paiement simulé).
 */
class OrderPaymentHandler
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ShopMailer $mailer,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** Idempotent : appeler deux fois ne décrémente pas le stock deux fois. */
    public function handlePaid(Order $order): void
    {
        if ($order->isPaid()) {
            return;
        }

        $order->markAsPaid();

        foreach ($order->getItems() as $item) {
            $product = $item->getProduct();
            if (null === $product) {
                continue;
            }

            if ($item->getQuantity() > $product->getStock()) {
                // Le client a payé : on honore la commande et on prévient l'équipe.
                $this->logger->warning('Stock négatif évité pour {product} (commande {reference}).', [
                    'product' => $product->getName(),
                    'reference' => $order->getReference(),
                ]);
            }
            $product->setStock($product->getStock() - $item->getQuantity());
        }

        $this->entityManager->flush();
        $this->mailer->sendOrderConfirmation($order);
    }
}
