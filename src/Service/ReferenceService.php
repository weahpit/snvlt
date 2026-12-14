<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
final class ReferenceService {
 private array $definitions;
 public function __construct(private Connection $db,private ScopeService $scope,private ExerciseService $exercises,#[Autowire('%kernel.project_dir%')] string $root) {$this->definitions=json_decode(file_get_contents($root.'/config/snvlt_references.json'),true,512,JSON_THROW_ON_ERROR);}
 public function definitions(): array {return $this->definitions;}
 public function definition(string $kind): array {if(!isset($this->definitions[$kind])){throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();}return $this->definitions[$kind];}
 public function table(string $kind): string {$this->definition($kind);return 'snvlt_ref_'.$kind;}
 public function rows(User $u,string $kind): array {
  $ids=array_column($this->scope->organizations($u),'id');if(!$ids){return [];}
  $rows=$this->db->executeQuery('SELECT * FROM '.$this->table($kind).' WHERE organization_id IN (:ids) ORDER BY data->>\'name\' LIMIT 500',['ids'=>$ids],['ids'=>\Doctrine\DBAL\ArrayParameterType::STRING])->fetchAllAssociative();
  foreach($rows as &$r){$r['fields']=json_decode($r['data'],true,512,JSON_THROW_ON_ERROR);if($kind==='foret'){$state=$this->db->fetchAssociative('SELECT * FROM snvlt_forest_exercise WHERE forest_id=:f AND exercise_id=:e',['f'=>$r['id'],'e'=>$this->exercises->requireId($u)]);$r['fields']['active_exercise']=$state?filter_var($state['active'],FILTER_VALIDATE_BOOL):false;$r['fields']['last_tree_number']=$state?(int)$state['last_tree_number']:0;}}return $rows;
 }
 public function get(User $u,string $kind,string $id): array {
  if(!Uuid::isValid($id)){throw new \InvalidArgumentException('Identifiant invalide.');}$r=$this->db->fetchAssociative('SELECT * FROM '.$this->table($kind).' WHERE id=:id',['id'=>$id]);if(!$r){throw new \InvalidArgumentException('Référence inconnue.');}$this->scope->assertOrganization($u,$r['organization_id']);$r['fields']=json_decode($r['data'],true,512,JSON_THROW_ON_ERROR);if($kind==='foret'){$state=$this->db->fetchAssociative('SELECT * FROM snvlt_forest_exercise WHERE forest_id=:f AND exercise_id=:e',['f'=>$r['id'],'e'=>$this->exercises->requireId($u)]);$r['fields']['active_exercise']=$state?filter_var($state['active'],FILTER_VALIDATE_BOOL):false;$r['fields']['last_tree_number']=$state?(int)$state['last_tree_number']:0;}return $r;
 }
 public function validate(User $u,string $kind,array $input,?string $id): array {
  $out=[];foreach($this->definition($kind)['fields'] as $k=>$spec){$v=$input[$k]??'';if(is_array($v)){throw new \InvalidArgumentException('Champ invalide.');}$v=trim((string)$v);if($spec['type']==='text' && !preg_match('/email|description|comment|message/i',$k)){$v=mb_strtoupper($v);}
   if($spec['required'] && $v===''){throw new \InvalidArgumentException($spec['label'].' : champ obligatoire.');}
   if($spec['type']==='bool'){$out[$k]=$v==='1';continue;}
   if($v===''){$out[$k]=null;continue;}
   if(mb_strlen($v)>500){throw new \InvalidArgumentException($spec['label'].' : trop long.');}
   if(in_array($spec['type'],['number','integer'],true)){if(!is_numeric($v) || (float)$v<0 || ($spec['type']==='integer' && !ctype_digit($v))){throw new \InvalidArgumentException($spec['label'].' : nombre positif requis.');}$out[$k]=$spec['type']==='integer'?(int)$v:(float)$v;continue;}
   if($spec['type']==='choice' && !in_array($v,$spec['choices'],true)){throw new \InvalidArgumentException('Choix invalide.');}
   if($spec['type']==='date'){$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v);if(!$d || $d->format('Y-m-d')!==$v){throw new \InvalidArgumentException('Date invalide.');}}
   if($spec['type']==='relation'){$this->get($u,$spec['target'],$v);if($spec['target']===$kind && $v===$id){throw new \InvalidArgumentException('Auto-rattachement interdit.');}}
   if($k==='hammer'){$v=strtoupper($v);if(!preg_match('/^[A-Z]{3}$/D',$v)){throw new \InvalidArgumentException('Marteau : trois lettres requises.');}}
   if(in_array($k,['number','code','hammer'],true) && $this->db->fetchOne('SELECT id FROM '.$this->table($kind).' WHERE upper(data->>:k)=upper(:v) AND id<>:id',['k'=>$k,'v'=>$v,'id'=>$id?:Uuid::v7()->toRfc4122()])){throw new \InvalidArgumentException($spec['label'].' déjà utilisé.');}
   if($spec['type']==='image' && !preg_match('/^[a-f0-9-]{36}\.(jpg|png|webp)$/D',$v)){throw new \InvalidArgumentException('Logo invalide.');}$out[$k]=$v;
  }
  if($kind==='foret' && $out['type']==='PEF' && !$out['canton_id']){throw new \InvalidArgumentException('Cantonnement obligatoire pour un PEF.');}
  if($kind==='cantonnement' && $out['department_id']){$dd=$this->get($u,'direction_departementale',$out['department_id']);if($dd['fields']['region_id']!==$out['region_id']){throw new \InvalidArgumentException('Le département doit appartenir à la région choisie.');}}
  if($kind==='exploitant'){
   $seen=[];$cursor=$out['parent_id'];while($cursor){if($cursor===$id || isset($seen[$cursor]) || count($seen)>20){throw new \InvalidArgumentException('Cycle de filiales interdit.');}$seen[$cursor]=true;$cursor=$this->get($u,'exploitant',$cursor)['fields']['parent_id'];}
   $members=array_values(array_unique(array_filter(array_map('trim',explode(',',strtoupper($out['members']??''))))));
   $min=$out['quality']==='GROUPEMENT COOPERATIVE'?7:($out['quality']==='GROUPEMENT DE SOCIETE CIVILE'?2:0);
   if(count($members)<$min){throw new \InvalidArgumentException('Groupement : '.$min.' marteaux distincts minimum.');}
   foreach($members as $hammer){if(!$this->db->fetchOne("SELECT id FROM snvlt_ref_exploitant WHERE data->>'hammer'=:h AND id<>:id",['h'=>$hammer,'id'=>$id?:Uuid::v7()->toRfc4122()])){throw new \InvalidArgumentException('Marteau membre non enregistré : '.$hammer);}}
   $out['members']=implode(',',$members);
  }
  return $out;
 }
 public function save(User $u,string $kind,array $input,string $org,?string $id): string {
  $this->scope->assertOrganization($u,$org);
  return $this->db->transactional(function()use($u,$kind,$input,$org,$id):string {
   $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374207)')->fetchOne();if($id){$this->get($u,$kind,$id);}
   $data=$this->validate($u,$kind,$input,$id);foreach($this->definition($kind)['fields'] as $k=>$spec){if($spec['type']==='relation' && !empty($data[$k])){$target=$this->get($u,$spec['target'],$data[$k]);if(!$this->scope->admin($u) && !in_array($target['organization_id'],array_column($this->scope->organizations($u),'id'),true)){throw new \Symfony\Component\Security\Core\Exception\AccessDeniedException();}}}$state=null;if($kind==='foret'){$state=['active'=>$data['active_exercise']?'true':'false','last'=>$data['last_tree_number']??0];unset($data['active_exercise'],$data['last_tree_number']);}$row=['organization_id'=>$org,'data'=>json_encode($data,JSON_THROW_ON_ERROR),'updated_at'=>time(),'updated_by'=>$u->getId()];
   if($id){$this->db->update($this->table($kind),$row,['id'=>$id]);}else{$id=Uuid::v7()->toRfc4122();$row+=['id'=>$id,'created_at'=>time(),'created_by'=>$u->getId()];$this->db->insert($this->table($kind),$row);}if($state){$this->db->executeStatement('INSERT INTO snvlt_forest_exercise(id,forest_id,exercise_id,active,last_tree_number) VALUES(:id,:f,:e,:a,:n) ON CONFLICT(forest_id,exercise_id) DO UPDATE SET active=EXCLUDED.active,last_tree_number=EXCLUDED.last_tree_number',['id'=>Uuid::v7()->toRfc4122(),'f'=>$id,'e'=>$this->exercises->requireId($u),'a'=>$state['active'],'n'=>$state['last']]);}return $id;
  });
 }
 public function delete(User $u,string $kind,string $id): void {
  $this->db->transactional(function()use($u,$kind,$id):void{
   $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374207)')->fetchOne();$record=$this->get($u,$kind,$id);if($kind==='exploitant' && !empty($record['fields']['hammer'])){if($this->db->fetchOne("SELECT id FROM snvlt_ref_exploitant WHERE :h = ANY(string_to_array(COALESCE(data->>'members',''),',')) AND id<>:id",['h'=>$record['fields']['hammer'],'id'=>$id])){throw new \InvalidArgumentException('Marteau utilisé par un groupement.');}}
   foreach($this->definitions as $k=>$def){foreach($def['fields'] as $field=>$s){if($s['type']==='relation' && $s['target']===$kind && $this->db->fetchOne('SELECT id FROM '.$this->table($k).' WHERE data->>:k=:id',['k'=>$field,'id'=>$id])){throw new \InvalidArgumentException('Référence utilisée : suppression interdite.');}}}
   $this->db->delete($this->table($kind),['id'=>$id]);
  });
 }
}
