<?php

namespace App\Repository\Administration;

use App\Entity\Administration\ApkVer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApkVer>
 *
 * @method ApkVer|null find($id, $lockMode = null, $lockVersion = null)
 * @method ApkVer|null findOneBy(array $criteria, array $orderBy = null)
 * @method ApkVer[]    findAll()
 * @method ApkVer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ApkVerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApkVer::class);
    }

//    /**
//     * @return ApkVer[] Returns an array of ApkVer objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?ApkVer
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
