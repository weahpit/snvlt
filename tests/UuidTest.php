<?php
namespace App\Tests;
use App\Entity\User;
use Symfony\Component\Uid\Uuid;
use PHPUnit\Framework\TestCase;
final class UuidTest extends TestCase
{
    public function testUserUuidV7IsAssignedBeforePersistence(): void
    {
        $a=new User(); $b=new User();
        self::assertTrue(Uuid::isValid($a->getId()));
        self::assertSame('7', $a->getId()[14]);
        self::assertNotSame($a->getId(),$b->getId());
    }
}
