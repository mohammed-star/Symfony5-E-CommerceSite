<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogController extends AbstractController
{
    private const PER_PAGE = 12;

    #[Route('/produits', name: 'app_catalog', methods: ['GET'])]
    public function index(
        Request $request,
        ProductRepository $products,
        CategoryRepository $categories,
        PaginatorInterface $paginator,
        #[MapQueryParameter] ?string $categorie = null,
        #[MapQueryParameter] ?string $q = null,
        #[MapQueryParameter] string $tri = 'recent',
    ): Response {
        $category = null;
        if (null !== $categorie && '' !== $categorie) {
            $category = $categories->findOneBy(['slug' => $categorie]) ?? throw $this->createNotFoundException('Catégorie introuvable.');
        }

        $pagination = $paginator->paginate(
            $products->createCatalogQuery($category, $q, $tri),
            max(1, $request->query->getInt('page', 1)),
            self::PER_PAGE,
        );

        return $this->render('catalog/index.html.twig', [
            'pagination' => $pagination,
            'categories' => $categories->findAllOrdered(),
            'currentCategory' => $category,
            'search' => $q,
            'sort' => \array_key_exists($tri, ProductRepository::SORTS) ? $tri : 'recent',
        ]);
    }

    #[Route('/produits/{slug}', name: 'app_product', methods: ['GET'])]
    public function show(#[MapEntity(mapping: ['slug' => 'slug'])] Product $product, ProductRepository $products): Response
    {
        return $this->render('catalog/show.html.twig', [
            'product' => $product,
            'related' => $products->findRelated($product),
        ]);
    }
}
