<?php
namespace App\Tests;
use App\Security\AttemptGuard;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
final class AttemptGuardTest extends KernelTestCase
{
    public function testEscalationPersistsAfterSuccess(): void
    {
        self::bootKernel(); $db=static::getContainer()->get(Connection::class);
        $guard=static::getContainer()->get(AttemptGuard::class);
        $keys=$guard->keys('test-'.bin2hex(random_bytes(8)).'@example.test','192.0.2.'.random_int(1,254));
        foreach ($keys as $key) { $db->executeStatement('DELETE FROM auth_guard WHERE guard_key=:k',['k'=>$key]); }
        try {
            self::assertSame(0,$guard->fail($keys)); self::assertSame(0,$guard->fail($keys));
            self::assertSame(300,$guard->fail($keys)); self::assertGreaterThan(0,$guard->remaining($keys));
            foreach ($keys as $key) { $db->executeStatement('UPDATE auth_guard SET blocked_until=0 WHERE guard_key=:k',['k'=>$key]); }
            $guard->success($keys[0]); $guard->fail($keys); $guard->fail($keys);
            self::assertSame(900,$guard->fail($keys));
        } finally { foreach ($keys as $key) { $db->executeStatement('DELETE FROM auth_guard WHERE guard_key=:k',['k'=>$key]); } }
    }
}
