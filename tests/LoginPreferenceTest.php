<?php
namespace App\Tests;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class LoginPreferenceTest extends WebTestCase
{
    public function testNoTwoFactorOptInOnLogin(): void
    {
        $client=static::createClient();$client->request('GET','/connexion');self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2','Espace Connexion');self::assertSelectorNotExists('input[name="enable_2fa"]');
    }
}
