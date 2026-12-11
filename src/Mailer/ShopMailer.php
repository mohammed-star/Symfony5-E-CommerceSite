<?php

declare(strict_types=1);

namespace App\Mailer;

use App\Entity\Order;
use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class ShopMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $shopEmail,
    ) {
    }

    public function sendWelcome(User $user): void
    {
        $this->mailer->send(
            $this->createEmail($user)
                ->subject('Bienvenue sur La Boutique Française !')
                ->htmlTemplate('emails/welcome.html.twig')
                ->context(['user' => $user])
        );
    }

    public function sendOrderConfirmation(Order $order): void
    {
        $this->mailer->send(
            $this->createEmail($order->getCustomer())
                ->subject(\sprintf('Confirmation de votre commande %s', $order->getReference()))
                ->htmlTemplate('emails/order_confirmation.html.twig')
                ->context(['order' => $order])
        );
    }

    private function createEmail(User $to): TemplatedEmail
    {
        return (new TemplatedEmail())
            ->from(new Address($this->shopEmail, 'La Boutique Française'))
            ->to(new Address($to->getEmail(), $to->getFullName()));
    }
}
