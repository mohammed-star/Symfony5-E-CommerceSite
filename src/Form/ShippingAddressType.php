<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<ShippingAddress> */
class ShippingAddressType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, ['label' => 'Nom complet', 'attr' => ['autocomplete' => 'name']])
            ->add('street', TextType::class, ['label' => 'Adresse', 'attr' => ['placeholder' => 'Rue et numéro', 'autocomplete' => 'street-address']])
            ->add('postalCode', TextType::class, ['label' => 'Code postal', 'attr' => ['autocomplete' => 'postal-code']])
            ->add('city', TextType::class, ['label' => 'Ville', 'attr' => ['autocomplete' => 'address-level2']])
            ->add('country', ChoiceType::class, [
                'label' => 'Pays',
                'choices' => ['Belgique' => 'BE', 'France' => 'FR', 'Luxembourg' => 'LU'],
            ])
            ->add('phone', TelType::class, ['label' => 'Téléphone (optionnel)', 'required' => false, 'attr' => ['autocomplete' => 'tel']])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ShippingAddress::class]);
    }
}
