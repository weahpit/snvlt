<?php
namespace App\Tests;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class AdministrationAccessTest extends WebTestCase
{
    public function testOrdinaryUserCannotOpenAdministration(): void
    {
        $client=static::createClient();$u=(new User())->setEmail('ordinary-'.bin2hex(random_bytes(5)).'@example.test')->setDisplayName('Ordinaire')->setRoles(['ROLE_USER']);
        $em=static::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);$u->setPassword('not-for-login');$em->persist($u);$em->flush();
        try { $client->loginUser($u);$client->request('GET','/admin/menus');self::assertResponseStatusCodeSame(403); }
        finally { $em=static::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);$stored=$em->find(User::class,$u->getId());if ($stored) { $em->remove($stored);$em->flush(); } }
    }
}
