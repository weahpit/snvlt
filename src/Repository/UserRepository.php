<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
* @implements PasswordUpgraderInterface<User>
 *
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @return User[] Returns an array of User objects
     */
    public function findMinefUsers(): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.actif = true')
            ->andWhere('u.code_operateur = 1 or u.code_groupe = 1')
            ->orderBy('u.nom_utilisateur, u.prenoms_utilisateur', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }
    public function findActiveUsers(int $minutes = 30): array
    {
        $limit = new \DateTimeImmutable("-{$minutes} minutes", new \DateTimeZone('UTC'));

        return $this->createQueryBuilder('u')
            ->where('u.last_activity > :limit')
            ->setParameter('limit', $limit)
            ->getQuery()
            ->getResult();
    }

}
