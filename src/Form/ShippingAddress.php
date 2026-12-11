<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Validator\Constraints as Assert;

/** DTO du formulaire de livraison. */
final class ShippingAddress
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    public string $fullName = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $street = '';

    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^\d{4,5}$/', message: 'Code postal invalide.')]
    public string $postalCode = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $city = '';

    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['BE', 'FR', 'LU'])]
    public string $country = 'BE';

    #[Assert\Regex(pattern: '/^\+?[0-9 .]{8,20}$/', message: 'Numéro de téléphone invalide.')]
    public ?string $phone = null;

    public function format(): string
    {
        $countries = ['BE' => 'Belgique', 'FR' => 'France', 'LU' => 'Luxembourg'];

        return implode("\n", array_filter([
            $this->fullName,
            $this->street,
            $this->postalCode.' '.$this->city,
            $countries[$this->country] ?? $this->country,
            $this->phone ? 'Tél. '.$this->phone : null,
        ]));
    }
}
