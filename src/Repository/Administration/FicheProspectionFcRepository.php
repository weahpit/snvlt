<?php

namespace App\Repository\Administration;

use App\Entity\Administration\FicheProspectionFc;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FicheProspectionFc>
 *
 * @method FicheProspectionFc|null find($id, $lockMode = null, $lockVersion = null)
 * @method FicheProspectionFc|null findOneBy(array $criteria, array $orderBy = null)
 * @method FicheProspectionFc[]    findAll()
 * @method FicheProspectionFc[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FicheProspectionFcRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FicheProspectionFc::class);
    }

//    /**
//     * @return FicheProspectionFc[] Returns an array of FicheProspectionFc objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('f')
//            ->andWhere('f.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('f.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?FicheProspectionFc
//    {
//        return $this->createQueryBuilder('f')
//            ->andWhere('f.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
