<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Product> */
class ProductRepository extends ServiceEntityRepository
{
    public const SORTS = [
        'recent' => ['p.createdAt', 'DESC'],
        'price_asc' => ['p.price', 'ASC'],
        'price_desc' => ['p.price', 'DESC'],
        'name' => ['p.name', 'ASC'],
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /** Requête du catalogue (filtre catégorie + recherche + tri), paginée par le contrôleur. */
    public function createCatalogQuery(?Category $category, ?string $search, string $sort = 'recent'): Query
    {
        [$sortField, $direction] = self::SORTS[$sort] ?? self::SORTS['recent'];

        $qb = $this->createQueryBuilder('p')
            ->addSelect('c')
            ->join('p.category', 'c')
            ->orderBy($sortField, $direction)
            ->addOrderBy('p.id', 'ASC');

        if (null !== $category) {
            $qb->andWhere('p.category = :category')->setParameter('category', $category);
        }

        $search = trim((string) $search);
        if ('' !== $search) {
            $qb->andWhere('LOWER(p.name) LIKE :search OR LOWER(p.subtitle) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($search).'%');
        }

        return $qb->getQuery();
    }

    /** @return list<Product> */
    public function findFeatured(int $limit = 4): array
    {
        /** @var list<Product> */
        return $this->createQueryBuilder('p')
            ->andWhere('p.isFeatured = true')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Product> */
    public function findRelated(Product $product, int $limit = 4): array
    {
        /** @var list<Product> */
        return $this->createQueryBuilder('p')
            ->andWhere('p.category = :category')
            ->andWhere('p != :product')
            ->setParameter('category', $product->getCategory())
            ->setParameter('product', $product)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, Product> indexés par id
     */
    public function findByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        /** @var array<int, Product> */
        return $this->createQueryBuilder('p', 'p.id')
            ->andWhere('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Product> */
    public function findLowStock(int $threshold = 5): array
    {
        /** @var list<Product> */
        return $this->createQueryBuilder('p')
            ->andWhere('p.stock <= :threshold')
            ->setParameter('threshold', $threshold)
            ->orderBy('p.stock', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
