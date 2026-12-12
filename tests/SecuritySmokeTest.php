<?php
namespace App\Tests;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class SecuritySmokeTest extends WebTestCase
{
    public function testLoginAndUnauthenticatedDashboard(): void
    {
        $client=static::createClient(); $client->request('GET','/'); self::assertResponseRedirects('/connexion');
        $client->request('GET','/connexion'); self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_csrf_token"]'); self::assertSelectorExists('input[name="human_answer"]');
        self::assertSelectorTextContains('h2','Espace Connexion');
    }
    public function testPostWithoutCsrfDoesNotAuthenticate(): void
    {
        $client=static::createClient(); $client->request('POST','/connexion',['email'=>'nobody@example.test','password'=>'Abcd123!']);
        self::assertResponseRedirects('/connexion'); $client->request('GET','/'); self::assertResponseRedirects('/connexion');
    }
}
