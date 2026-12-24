<?php

namespace App\Repository;

use App\Entity\References\TypeDiffusion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TypeDiffusion>
 *
 * @method TypeDiffusion|null find($id, $lockMode = null, $lockVersion = null)
 * @method TypeDiffusion|null findOneBy(array $criteria, array $orderBy = null)
 * @method TypeDiffusion[]    findAll()
 * @method TypeDiffusion[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TypeDiffusionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TypeDiffusion::class);
    }

//    /**
//     * @return TypeDiffusion[] Returns an array of TypeDiffusion objects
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

//    public function findOneBySomeField($value): ?TypeDiffusion
//    {
//        return $this->createQueryBuilder('t')
//            ->andWhere('t.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
