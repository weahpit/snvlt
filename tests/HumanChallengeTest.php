<?php
namespace App\Tests;
use App\Security\HumanChallenge;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
final class HumanChallengeTest extends TestCase
{
    public function testSingleUseAndHoneypot(): void
    {
        $r=Request::create('/connexion','POST'); $r->setSession(new Session(new MockArraySessionStorage()));
        $h=new HumanChallenge(); $q=$h->issue($r); preg_match('/(\d+) \+ (\d+)/',$q,$m);
        $r->request->set('human_answer',(string)((int)$m[1]+(int)$m[2]));
        self::assertTrue($h->check($r)); self::assertFalse($h->check($r));
        $h->issue($r); $r->request->set('website','bot'); self::assertFalse($h->check($r));
    }
}
