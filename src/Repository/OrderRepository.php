<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Order;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Order> */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function countByStatus(OrderStatus $status): int
    {
        return $this->count(['status' => $status]);
    }

    /** Chiffre d'affaires (commandes payées ou expédiées, frais de port inclus), en centimes. */
    public function getRevenue(): int
    {
        $statuses = [OrderStatus::Paid, OrderStatus::Shipped];

        $items = $this->getEntityManager()
            ->createQuery('SELECT COALESCE(SUM(i.unitPrice * i.quantity), 0) FROM App\Entity\OrderItem i JOIN i.order o WHERE o.status IN (:statuses)')
            ->setParameter('statuses', $statuses)
            ->getSingleScalarResult();

        $shipping = $this->createQueryBuilder('o')
            ->select('COALESCE(SUM(o.shippingCost), 0)')
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('statuses', $statuses)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $items + (int) $shipping;
    }

    /** @return list<Order> */
    public function findLatest(int $limit = 5): array
    {
        /** @var list<Order> */
        return $this->createQueryBuilder('o')
            ->addSelect('c')
            ->join('o.customer', 'c')
            ->orderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
