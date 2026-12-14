<?php
namespace App\EventSubscriber;
use App\Entity\User;
use App\Service\{TableTools,PermissionService,ScopeService};
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\{KernelEvents,Event\ResponseEvent};
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
final class TableToolsSubscriber implements EventSubscriberInterface {
 public function __construct(private TableTools $tables,private TokenStorageInterface $tokens,private PermissionService $permissions,private ScopeService $scope) {}
 public static function getSubscribedEvents(): array {return [KernelEvents::RESPONSE=>['enhance',-20]];}
 public function enhance(ResponseEvent $e): void {
  $r=$e->getRequest();$response=$e->getResponse();$u=$this->tokens->getToken()?->getUser();if(!$e->isMainRequest() || !$r->isMethod('GET') || !$u instanceof User || $response->getStatusCode()!==200 || !str_contains($response->headers->get('Content-Type','text/html'),'text/html') || !class_exists(\DOMDocument::class)){return;}$html=$response->getContent();if(!is_string($html) || !str_contains($html,'<table')){return;}
  $route=(string)$r->attributes->get('_route');if(str_contains($route,'print')){return;}$base=str_starts_with($route,'app_reference')?'app_references':(str_starts_with($route,'app_operation')?'app_operations':(string)$r->attributes->get('_snvlt_base_route',$route));$can=$this->scope->admin($u) || $this->permissions->canRoute($u,$base,'impression');
  $result=$this->tables->enhance($html,$r,$can);$response->setContent($result->getContent());foreach($result->headers->all() as $k=>$v){$response->headers->set($k,$v);}
 }
}