<?php
namespace App\Tests\EventSubscriber;
use App\EventSubscriber\UsualFieldsSubscriber;
use PHPUnit\Framework\TestCase;
final class UsualFieldsSubscriberTest extends TestCase {
 public function testExceptions(): void {$result=(new UsualFieldsSubscriber())->values(['first'=>'Élodie','name'=>'Forêt','email'=>'test@example.test','password'=>'SecretAa1!','description'=>'Une description','fields'=>['name'=>'Forêt','description'=>'Texte libre'],'appearance'=>['app_title'=>'Mon titre']]);self::assertSame('ÉLODIE',$result['first']);self::assertSame('FORÊT',$result['fields']['name']);self::assertSame('Une description',$result['description']);self::assertSame('Texte libre',$result['fields']['description']);self::assertSame('test@example.test',$result['email']);self::assertSame('SecretAa1!',$result['password']);self::assertSame('Mon titre',$result['appearance']['app_title']);}
}