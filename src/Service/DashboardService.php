<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
final class DashboardService {
 public function __construct(private Connection $db,private ScopeService $scope,private ExerciseService $exercises,private OperationService $operations) {}
 public function data(User $u): array {
  $orgs=$this->scope->organizations($u);$ids=array_column($orgs,'id');$e=$this->exercises->requireId($u);$counts=[];
  try{$this->operations->access($u,'lecture');$visible=true;}catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException){$visible=false;}
  if($ids && $visible){$counts=$this->db->executeQuery('SELECT kind,COUNT(*) AS total FROM snvlt_operation WHERE exercise_id=:e AND (organization_id IN (:ids) OR destination_id IN (:ids)) GROUP BY kind',['e'=>$e,'ids'=>$ids],['ids'=>\Doctrine\DBAL\ArrayParameterType::STRING])->fetchAllKeyValue();}
  $profile=$this->scope->admin($u)?'Administration':($u->getOperatorKey()??'Utilisateur');
  $kinds=match($profile){'EXPLOITANT FORESTIER'=>['inventory','felling','transport','alert'],'TRANSFORMATEUR DU BOIS'=>['reception','transformation','package','alert'],'EXPORTATEUR','COMMERCANT'=>['package','transport','alert'],'OBSERVATEUR INDEPENDANT'=>['alert'],default=>['inventory','transport','reception','alert']};
  $allKinds=$this->operations->kinds($u);if(count($allKinds)>count($kinds)){$kinds=array_keys($allKinds);}$metrics=[];foreach($kinds as $k){$metrics[]=['label'=>OperationService::KINDS[$k],'value'=>$visible?(int)($counts[$k]??0):null];}
  $max=max([1,...array_map(fn($m)=>(int)($m['value']??0),$metrics)]);foreach($metrics as &$metric){$metric['bar_height']=(int)round(140*(int)($metric['value']??0)/$max);}unset($metric);
  return ['profile'=>$profile,'metrics'=>$metrics,'organizations'=>count($orgs),'visible'=>$visible];
 }
}
