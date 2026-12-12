<?php
namespace App\Tests;
use App\Entity\User;
use App\Security\EmailCode;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
final class EmailCodeTest extends KernelTestCase
{
    public function testSingleUseThrottleAndThreeAttempts(): void
    {
        self::bootKernel(); $c=static::getContainer(); $em=$c->get(EntityManagerInterface::class); $db=$c->get(Connection::class);
        $u=(new User())->setEmail('otp-'.bin2hex(random_bytes(6)).'@example.test')->setDisplayName('Test OTP')->setPassword('not-a-login-hash');
        $em->persist($u);$em->flush();
        $received=''; $mailer=$this->createMock(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(function (Email $email) use (&$received): void { preg_match('/sécurité : (\d{6})/u',$email->getTextBody(),$m); $received=$m[1]; });
        $codes=new EmailCode($db,$mailer,'test-secret','security@example.test');
        try {
            $id=$codes->issue($u,'login'); self::assertMatchesRegularExpression('/^\d{6}$/',$received);
            self::assertFalse($codes->verify($id,\Symfony\Component\Uid\Uuid::v7()->toRfc4122(),'login',$received));
            self::assertTrue($codes->verify($id,$u->getId(),'login',$received));
            self::assertFalse($codes->verify($id,$u->getId(),'login',$received));
            try { $codes->issue($u,'login'); self::fail('Envoi rapproché accepté'); } catch (\RuntimeException $e) { self::assertStringContainsString('patienter',$e->getMessage()); }
            $db->executeStatement('UPDATE auth_email_code SET created_at=created_at-61 WHERE user_id=:u',['u'=>$u->getId()]);
            $id=$codes->issue($u,'login'); $correct=$received; $wrong=$correct==='000000'?'999999':'000000';
            for ($i=0;$i<3;$i++) { self::assertFalse($codes->verify($id,$u->getId(),'login',$wrong)); }
            self::assertFalse($codes->verify($id,$u->getId(),'login',$correct));
        } finally { $em->remove($u);$em->flush(); }
    }
}
