<?php
namespace App\EventSubscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\{KernelEvents,Event\RequestEvent};
final class UsualFieldsSubscriber implements EventSubscriberInterface {
 public static function getSubscribedEvents(): array {return [KernelEvents::REQUEST=>['normalize',8]];}
 public function normalize(RequestEvent $e): void {if(!$e->isMainRequest() || !$e->getRequest()->isMethod('POST')){return;}$r=$e->getRequest();$r->request->replace($this->values($r->request->all()));}
 public function values(array $data): array {$keys=['first','last','first_name','last_name','name','display_name','structure_name','responsible','location','city','country','family','hammer','members','code','number'];foreach($data as $k=>$v){if(in_array($k,['_token','password','confirm','email','description','content','message','appearance'],true)){continue;}if(is_array($v)){$data[$k]=$this->values($v);}elseif(is_string($v) && in_array($k,$keys,true)){$data[$k]=mb_strtoupper(trim($v));}}return $data;}
}