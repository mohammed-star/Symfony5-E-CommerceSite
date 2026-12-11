<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Product;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Product> */
final class ProductCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Product::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Produit')
            ->setEntityLabelInPlural('Produits')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['name', 'subtitle', 'category.name']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('category')->add('isFeatured')->add('stock');
    }

    public function configureFields(string $pageName): iterable
    {
        yield ImageField::new('image')
            ->setBasePath('uploads/products')
            ->setUploadDir('public/uploads/products')
            ->setUploadedFileNamePattern('[slug]-[contenthash].[extension]')
            ->setRequired(false);
        yield TextField::new('name', 'Nom');
        yield SlugField::new('slug')->setTargetFieldName('name')->hideOnIndex();
        yield TextField::new('subtitle', 'Sous-titre')->hideOnIndex();
        yield AssociationField::new('category', 'Catégorie');
        yield MoneyField::new('price', 'Prix')->setCurrency('EUR')->setStoredAsCents();
        yield IntegerField::new('stock', 'Stock')
            ->formatValue(static fn (int $value): string => $value <= 5 ? $value.' ⚠' : (string) $value);
        yield BooleanField::new('isFeatured', 'Mis en avant');
        yield TextareaField::new('description', 'Description')->hideOnIndex();
    }
}
