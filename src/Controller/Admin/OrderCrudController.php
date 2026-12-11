<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Enum\OrderStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Order> */
final class OrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Commande')
            ->setEntityLabelInPlural('Commandes')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['reference', 'customer.email', 'customer.lastname']);
    }

    public function configureActions(Actions $actions): Actions
    {
        // Une commande naît d'un achat client : pas de création ni suppression manuelle.
        return $actions
            ->disable(Action::NEW, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('status')->add('createdAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('reference', 'Référence')->setDisabled();
        yield AssociationField::new('customer', 'Client')->setDisabled();
        yield DateTimeField::new('createdAt', 'Date')->setDisabled();
        yield ChoiceField::new('status', 'Statut')
            ->setChoices(array_combine(
                array_map(static fn (OrderStatus $s): string => $s->label(), OrderStatus::cases()),
                OrderStatus::cases(),
            ))
            ->renderAsBadges(array_combine(
                array_map(static fn (OrderStatus $s): string => $s->value, OrderStatus::cases()),
                array_map(static fn (OrderStatus $s): string => $s->color(), OrderStatus::cases()),
            ));
        yield MoneyField::new('total', 'Total')->setCurrency('EUR')->setStoredAsCents()->hideOnForm();
        yield TextareaField::new('shippingAddress', 'Adresse de livraison')->hideOnIndex()->setDisabled();
        yield CollectionField::new('items', 'Articles')
            ->onlyOnDetail()
            ->setTemplatePath('admin/field/order_items.html.twig');
    }
}
