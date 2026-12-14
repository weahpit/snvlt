<?php
namespace App\Service;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;
final class ConfigurationService {
 public function __construct(private Connection $db,private ExerciseService $exercises) {}
 public function configure(int $year): void {
  $this->db->transactional(function()use($year):void {
   $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374208)')->fetchOne();
   $menus=['app_references'=>'Références','app_reports'=>'Rapports d’activité','structure_groups'=>'Groupes de mon organisation'];$ids=[];
   foreach($menus as $route=>$name){$id=$this->db->fetchOne('SELECT id FROM app_menu WHERE classname=:r',['r'=>$route]);if(!$id){$id=Uuid::v7()->toRfc4122();$this->db->insert('app_menu',['id'=>$id,'name'=>$name,'icon'=>'folder','classname'=>$route,'position'=>count($ids)+20]);}$ids[$route]=$id;}
   foreach(\App\Entity\User::OPERATORS as $operator){$name='Profil '.$operator;$gid=$this->db->fetchOne('SELECT id FROM system_group WHERE name=:n AND system=true',['n'=>$name]);if($gid){continue;}$gid=Uuid::v7()->toRfc4122();$this->db->insert('system_group',['id'=>$gid,'name'=>$name,'system'=>'true']);
    foreach($ids as $route=>$mid){$mask=match($route){'app_references'=>5,'structure_groups'=>15,'app_reports'=>3,default=>$operator==='OBSERVATEUR INDEPENDANT'?1:3};$this->db->insert('group_permission',['id'=>Uuid::v7()->toRfc4122(),'group_id'=>$gid,'menu_id'=>$mid,'mask'=>$mask]);}
   }
   if(!(int)$this->db->fetchOne('SELECT COUNT(*) FROM snvlt_exercise')){$this->exercises->create($year);}
  });
 }
}
