<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class ScopeService {
 public function __construct(private Connection $db) {}
 public function admin(User $u): bool {return (bool)array_intersect(['ROLE_ADMIN','ROLE_SUPER_ADMIN'],$u->getRoles());}
 public function organizations(User $u): array {
  if($this->admin($u)){return $this->db->fetchAllAssociative('SELECT * FROM snvlt_organization WHERE active=true ORDER BY name');}
  if(!$u->getOrganizationId()){return [];}
  $supervises=in_array($u->getOperatorKey(),['MINEF','DIRECTION REGIONALE','DIRECTION DEPARTEMENTALE','CANTONNEMENT FORESTIER','SODEFOR'],true);
  if(!$supervises){return $this->db->fetchAllAssociative('SELECT * FROM snvlt_organization WHERE id=:id AND active=true',['id'=>$u->getOrganizationId()]);}
  return $this->db->fetchAllAssociative('WITH RECURSIVE tree AS (SELECT * FROM snvlt_organization WHERE id=:id UNION SELECT o.* FROM snvlt_organization o JOIN tree t ON o.parent_id=t.id) SELECT * FROM tree WHERE active=true ORDER BY name',['id'=>$u->getOrganizationId()]);
 }
 public function assertOrganization(User $u,string $id): void {if(!in_array($id,array_column($this->organizations($u),'id'),true)){throw new AccessDeniedException('Organisation hors de votre périmètre.');}}
 public function delegated(User $u,string $cap): bool {return in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true) || (bool)$this->db->fetchOne('SELECT id FROM snvlt_delegation WHERE user_id=:u AND capability=:c AND expires_at>:n',['u'=>$u->getId(),'c'=>$cap,'n'=>time()]);}
}
