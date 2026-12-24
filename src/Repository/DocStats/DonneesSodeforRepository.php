<?php

namespace App\Repository\DocStats;

use App\Entity\DocStats\DonneesSodefor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DonneesSodefor>
 *
 * @method DonneesSodefor|null find($id, $lockMode = null, $lockVersion = null)
 * @method DonneesSodefor|null findOneBy(array $criteria, array $orderBy = null)
 * @method DonneesSodefor[]    findAll()
 * @method DonneesSodefor[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class DonneesSodeforRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DonneesSodefor::class);
    }

//    /**
//     * @return DonneesSodefor[] Returns an array of DonneesSodefor objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('d.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?DonneesSodefor
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
