<?php
namespace App\Tests\EventSubscriber;
use App\EventSubscriber\ClientApiSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\HttpKernel\{HttpKernelInterface,Event\ResponseEvent};
final class ClientApiSubscriberTest extends TestCase {
 private function wrap(Response $response,bool $api=true): Response {
  if(!class_exists(\DOMDocument::class)){$this->markTestSkipped('Extension DOM requise.');}
  $request=Request::create('/espace');if($api){$request->headers->set('X-SNVLT-Client','twig-api-v1');}
  $event=new ResponseEvent($this->createMock(HttpKernelInterface::class),$request,HttpKernelInterface::MAIN_REQUEST,$response);(new ClientApiSubscriber())->wrap($event);return $response;
 }
 private function html(int $status=200): Response {return new Response('<!DOCTYPE html><html lang="fr" data-theme="blanc"><head><title>SNVLT épreuve</title></head><body class="dashboard-page"><main id="main">Données échantillon</main><script src="/evil.js"></script></body></html>',$status,['Content-Type'=>'text/html; charset=UTF-8','X-Test'=>'retained']);}
 public function testJsonEnvelopeAndScriptRemoval(): void {$response=$this->wrap($this->html());$payload=json_decode($response->getContent(),true,512,JSON_THROW_ON_ERROR);self::assertSame('snvlt.twig-api.v1',$payload['protocol']);self::assertSame('SNVLT épreuve',$payload['title']);self::assertSame('blanc',$payload['theme']);self::assertStringNotContainsString('<script',$payload['html']);self::assertStringContainsString('Données échantillon',$payload['html']);self::assertSame('retained',$response->headers->get('X-Test'));}
 public function testStandardHtmlUnchanged(): void {$response=$this->html();$before=$response->getContent();$this->wrap($response,false);self::assertSame($before,$response->getContent());}
 public function testValidationErrorStatusPreserved(): void {$response=$this->wrap($this->html(422));$payload=json_decode($response->getContent(),true,512,JSON_THROW_ON_ERROR);self::assertSame(422,$response->getStatusCode());self::assertFalse($payload['ok']);}
 public function testAttachmentNotWrapped(): void {$response=$this->html();$response->headers->set('Content-Disposition','attachment; filename="table.html"');$before=$response->getContent();$this->wrap($response);self::assertSame($before,$response->getContent());}
}
