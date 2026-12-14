<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class OperationService {
 public const KINDS=['inventory'=>'Inventaire','felling'=>'Abattage','transport'=>'Transport de grumes','reception'=>'Réception de grumes','transformation'=>'Transformation','package'=>'Colis','alert'=>'Alerte'];
 public function __construct(private Connection $db,private ExerciseService $exercises,private ScopeService $scope,private PermissionService $permissions) {}
 public function kinds(User $u): array {
  if(in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true) || ($this->scope->admin($u) && $this->scope->delegated($u,'operator_intervention'))){return self::KINDS;}
  $activities=[$u->getOperatorKey()];if($u->getOrganizationId()){$value=$this->db->fetchOne('SELECT activities FROM snvlt_organization WHERE id=:id',['id'=>$u->getOrganizationId()]);if($value){$activities=array_merge($activities,json_decode($value,true,512,JSON_THROW_ON_ERROR));}}
  $keys=[];foreach($activities as $activity){$keys=array_merge($keys,match($activity){'EXPLOITANT FORESTIER'=>['inventory','felling','transport','alert'],'TRANSFORMATEUR DU BOIS'=>['reception','transformation','package','alert'],'EXPORTATEUR','COMMERCANT'=>['package','transport','alert'],default=>['alert']});}
  return array_intersect_key(self::KINDS,array_flip($keys));
 }
 public function access(User $u,string $action): void {if($u->getOperatorKey()==='OBSERVATEUR INDEPENDANT' && $action!=='lecture'){throw new AccessDeniedException('Observateur : consultation seulement du registre ; utilisez les rapports et alertes dédiés.');}if(in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true)){return;}if($this->scope->admin($u)){if($action==='lecture' || $this->scope->delegated($u,'operator_intervention')){return;}throw new AccessDeniedException('Intervention soumise à délégation du Super Admin.');}if(!$this->permissions->canRoute($u,'app_operations',$action)){throw new AccessDeniedException('Permission métier requise.');}}
 public function rows(User $u): array {
  $this->access($u,'lecture');$ids=array_column($this->scope->organizations($u),'id');if(!$ids){return [];}
  return $this->db->executeQuery('SELECT x.*,o.name AS organization,d.name AS destination FROM snvlt_operation x JOIN snvlt_organization o ON o.id=x.organization_id LEFT JOIN snvlt_organization d ON d.id=x.destination_id WHERE x.exercise_id=:e AND (x.organization_id IN (:ids) OR x.destination_id IN (:ids)) ORDER BY x.created_at DESC LIMIT 500',['e'=>$this->exercises->requireId($u),'ids'=>$ids],['ids'=>\Doctrine\DBAL\ArrayParameterType::STRING])->fetchAllAssociative();
 }
 public function save(User $u,array $data): string {
  $this->access($u,'ecriture');$kind=$data['kind']??'';$reference=trim($data['reference']??'');$description=trim($data['description']??'');$quantity=$data['quantity']??'';$org=$data['organization']??'';$destination=($data['destination']??'')?:null;
  if(!isset($this->kinds($u)[$kind]) || !$reference || mb_strlen($reference)>80 || !$description || mb_strlen($description)>5000 || !is_numeric($quantity) || (float)$quantity<0 || (float)$quantity>999999999999){throw new \InvalidArgumentException('Déclaration invalide.');}
  $this->scope->assertOrganization($u,$org);if($destination && (!Uuid::isValid($destination) || !$this->db->fetchOne('SELECT id FROM snvlt_organization WHERE id=:id AND active=true',['id'=>$destination]))){throw new \InvalidArgumentException('Destination invalide.');}
  if($kind==='transport' && (!$destination || $destination===$org)){throw new \InvalidArgumentException('Destination distincte requise pour un transport.');}
  $e=$this->exercises->requireId($u);$id=Uuid::v7()->toRfc4122();if($this->db->fetchOne('SELECT id FROM snvlt_operation WHERE exercise_id=:e AND organization_id=:o AND reference=:r',['e'=>$e,'o'=>$org,'r'=>$reference])){throw new \InvalidArgumentException('Référence déjà déclarée dans cet exercice.');}
  $this->db->insert('snvlt_operation',['id'=>$id,'exercise_id'=>$e,'organization_id'=>$org,'destination_id'=>$destination,'kind'=>$kind,'reference'=>$reference,'description'=>$description,'quantity'=>(string)$quantity,'created_by'=>$u->getId(),'created_at'=>time()]);return $id;
 }
 public function decide(User $u,string $id,bool $accept,string $reason): void {
  $this->access($u,'ecriture');if(!Uuid::isValid($id)){throw new \InvalidArgumentException('Identifiant invalide.');}
  $this->db->transactional(function()use($u,$id,$accept,$reason):void {
   $x=$this->db->fetchAssociative('SELECT * FROM snvlt_operation WHERE id=:id AND exercise_id=:e FOR UPDATE',['id'=>$id,'e'=>$this->exercises->requireId($u)]);if(!$x){throw new \InvalidArgumentException('Déclaration inconnue dans cet exercice.');}
   $ids=array_column($this->scope->organizations($u),'id');$isDestination=$x['destination_id'] && $x['destination_id']===$u->getOrganizationId();
   $supervises=in_array($u->getOperatorKey(),['MINEF','DIRECTION REGIONALE','DIRECTION DEPARTEMENTALE','CANTONNEMENT FORESTIER','POSTE DE CONTROLE','SODEFOR'],true);
   if(!$this->scope->admin($u) && !$isDestination && !($supervises && in_array($x['organization_id'],$ids,true))){throw new AccessDeniedException('Décision réservée au destinataire ou au superviseur.');}
   if($x['status']!=='declared'){throw new \InvalidArgumentException('Déclaration déjà traitée.');}if((!$accept && mb_strlen(trim($reason))<5) || mb_strlen($reason)>2000){throw new \InvalidArgumentException('Motif de refus requis (5 à 2000 caractères).');}
   $this->db->update('snvlt_operation',['status'=>$accept?'accepted':'rejected','reason'=>$reason,'decided_by'=>$u->getId()],['id'=>$id]);
  });
 }
}
