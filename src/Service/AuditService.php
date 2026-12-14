<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;
final class AuditService {
 public function __construct(private Connection $db) {}
 public function log(?User $u,string $action,string $resource,array $detail=[]): void {
  foreach (['password','token','secret','code','_token','_csrf_token'] as $key) {unset($detail[$key]);}
  $this->db->insert('snvlt_audit',['id'=>Uuid::v7()->toRfc4122(),'user_id'=>$u?->getId(),'action'=>mb_substr($action,0,80),'resource'=>mb_substr($resource,0,180),'detail'=>json_encode($detail,JSON_THROW_ON_ERROR),'created_at'=>time()]);
 }
 public function notify(string $user,string $title,string $route,array $params=[]): void { $this->db->insert('snvlt_notification',['id'=>Uuid::v7()->toRfc4122(),'user_id'=>$user,'title'=>$title,'target_route'=>$route,'target_params'=>json_encode($params,JSON_THROW_ON_ERROR),'created_at'=>time()]); }
}
