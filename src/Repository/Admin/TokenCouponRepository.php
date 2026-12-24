<?php

namespace App\Repository\Admin;

use App\Entity\Admin\TokenCoupon;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TokenCoupon>
 *
 * @method TokenCoupon|null find($id, $lockMode = null, $lockVersion = null)
 * @method TokenCoupon|null findOneBy(array $criteria, array $orderBy = null)
 * @method TokenCoupon[]    findAll()
 * @method TokenCoupon[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TokenCouponRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TokenCoupon::class);
    }

//    /**
//     * @return TokenCoupon[] Returns an array of TokenCoupon objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('t')
//            ->andWhere('t.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('t.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?TokenCoupon
//    {
//        return $this->createQueryBuilder('t')
//            ->andWhere('t.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
