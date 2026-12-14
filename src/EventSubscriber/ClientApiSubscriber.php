<?php
namespace App\EventSubscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\{KernelEvents,Event\ResponseEvent};
use Symfony\Component\HttpFoundation\{JsonResponse,Response};
/** Opt-in presentation API. Controllers, authentication and CSRF remain unchanged. */
final class ClientApiSubscriber implements EventSubscriberInterface {
 public static function getSubscribedEvents(): array {return [KernelEvents::RESPONSE=>['wrap',-40]];}
 public function wrap(ResponseEvent $event): void {
  $request=$event->getRequest();$response=$event->getResponse();
  if(!$event->isMainRequest() || $request->headers->get('X-SNVLT-Client')!=='twig-api-v1' || $response->isRedirection() || $response->getStatusCode()===204 || $response->getStatusCode()===304 || $response->headers->has('Content-Disposition') || !str_contains($response->headers->get('Content-Type',''),'text/html') || !class_exists(\DOMDocument::class)){return;}
  $html=$response->getContent();if(!is_string($html) || !str_contains(strtolower($html),'<body')){return;}
  $doc=new \DOMDocument('1.0','UTF-8');$prior=libxml_use_internal_errors(true);try{$doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($prior);}
  $body=$doc->getElementsByTagName('body')->item(0);$root=$doc->getElementsByTagName('html')->item(0);if(!$body || !$root){return;}
  // Scripts are immutable assets from the initial page, never response payloads.
  $xpath=new \DOMXPath($doc);foreach(iterator_to_array($xpath->query('.//script | .//iframe | .//object | .//embed',$body)) as $node){$node->parentNode?->removeChild($node);}
  $fragment='';foreach($body->childNodes as $node){$fragment.=$doc->saveHTML($node);}
  $payload=['protocol'=>'snvlt.twig-api.v1','ok'=>$response->isSuccessful(),'status'=>$response->getStatusCode(),'url'=>$request->getUri(),'title'=>$doc->getElementsByTagName('title')->item(0)?->textContent??'SNVLT','html'=>$fragment,'bodyClass'=>$body->getAttribute('class'),'theme'=>$root->getAttribute('data-theme'),'lang'=>$root->getAttribute('lang')];
  $json=new JsonResponse($payload,$response->getStatusCode());$response->setContent($json->getContent());$response->headers->set('Content-Type','application/json; charset=UTF-8');$response->headers->remove('Content-Length');$response->headers->remove('ETag');$response->headers->set('X-SNVLT-Protocol','snvlt.twig-api.v1');$response->setVary('X-SNVLT-Client',false);$response->headers->set('Cache-Control','no-store, private');
 }
}
