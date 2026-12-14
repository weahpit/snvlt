<?php
namespace App\Controller;
use App\Service\{OperationService,ScopeService,ExerciseService,AuditService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_USER')]
final class OperationController extends AbstractController {
 #[Route('/activites',name:'app_operations',defaults:['_snvlt_label'=>'Activités','_snvlt_catalog'=>true],methods:['GET','POST'])]
 public function index(Request $r,OperationService $s,ScopeService $scope,Connection $db,AuditService $a): Response {
  if($r->isMethod('POST')){if(!$this->isCsrfTokenValid('operation',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}try{$id=$s->save($this->getUser(),$r->request->all());$a->log($this->getUser(),'operation.declare',$id);$dest=$r->request->getString('destination');if($dest && Uuid::isValid($dest)){$manager=$db->fetchOne('SELECT manager_id FROM snvlt_organization WHERE id=:id',['id'=>$dest]);if($manager){$a->notify($manager,'Nouvelle déclaration à destination de votre organisation','app_operations');}}$this->addFlash('success','Déclaration enregistrée.');}catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}return $this->redirectToRoute('app_operations');}
  $write=true;try{$s->access($this->getUser(),'ecriture');}catch(\Symfony\Component\Security\Core\Exception\AccessDeniedException){$write=false;}
  return $this->render('operations/index.html.twig',['rows'=>$s->rows($this->getUser()),'kinds'=>$s->kinds($this->getUser()),'organizations'=>$scope->organizations($this->getUser()),'destinations'=>$db->fetchAllAssociative('SELECT id,name FROM snvlt_organization WHERE active=true ORDER BY name'),'write'=>$write]);
 }
 #[Route('/activites/{id}/decision',name:'app_operation_decide',methods:['POST'])]
 public function decide(string $id,Request $r,OperationService $s,AuditService $a): Response {if(!$this->isCsrfTokenValid('operation_'.$id,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}try{$s->decide($this->getUser(),$id,$r->request->getString('status')==='accepted',trim($r->request->getString('reason')));$a->log($this->getUser(),'operation.decide',$id,['status'=>$r->request->getString('status')]);$this->addFlash('success','Décision enregistrée.');}catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}return $this->redirectToRoute('app_operations');}
 #[Route('/rapports',name:'app_reports',defaults:['_snvlt_label'=>'Rapports','_snvlt_catalog'=>true],methods:['GET','POST'])]
 public function reports(Request $r,Connection $db,ScopeService $scope,ExerciseService $exercise,AuditService $audit): Response {
  $u=$this->getUser();$ids=array_column($scope->organizations($u),'id');$e=$exercise->requireId($u);
  if($r->isMethod('POST')){if(!$this->isCsrfTokenValid('report',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
   $title=trim($r->request->getString('title'));$body=trim($r->request->getString('body'));$oid=$u->getOrganizationId();if(!$oid || !$title || mb_strlen($title)>180 || mb_strlen($body)<10 || mb_strlen($body)>30000){$this->addFlash('error','Rapport invalide.');}else{$scope->assertOrganization($u,$oid);$id=Uuid::v7()->toRfc4122();$db->insert('snvlt_report',['id'=>$id,'exercise_id'=>$e,'organization_id'=>$oid,'title'=>$title,'body'=>$body,'created_by'=>$u->getId(),'created_at'=>time()]);$audit->log($u,'report.submit',$id);$this->addFlash('success','Rapport soumis à validation.');}return $this->redirectToRoute('app_reports');
  }
  $rows=$ids?$db->executeQuery('SELECT r.*,o.name AS organization FROM snvlt_report r JOIN snvlt_organization o ON o.id=r.organization_id WHERE r.exercise_id=:e AND r.organization_id IN (:ids) ORDER BY created_at DESC LIMIT 200',['e'=>$e,'ids'=>$ids],['ids'=>\Doctrine\DBAL\ArrayParameterType::STRING])->fetchAllAssociative():[];
  return $this->render('operations/reports.html.twig',['rows'=>$rows]);
 }
 #[Route('/rapports/{id}/decision',name:'app_report_decide',methods:['POST'])]
 public function reportDecision(string $id,Request $r,Connection $db,ScopeService $scope,ExerciseService $e,AuditService $a): Response {
  if(!$this->isCsrfTokenValid('report_'.$id,$r->request->getString('_token')) || !Uuid::isValid($id)){throw $this->createAccessDeniedException();}
  if(!$scope->admin($this->getUser()) && !($this->getUser()->getOperatorKey()==='MINEF' && $this->isGranted('ROLE_STRUCTURE_MANAGER'))){throw $this->createAccessDeniedException();}
  $db->transactional(function()use($db,$id,$r,$scope,$e,$a):void{$x=$db->fetchAssociative('SELECT * FROM snvlt_report WHERE id=:id AND exercise_id=:e FOR UPDATE',['id'=>$id,'e'=>$e->requireId($this->getUser())]);if(!$x || $x['status']!=='submitted'){throw $this->createAccessDeniedException();}$scope->assertOrganization($this->getUser(),$x['organization_id']);$status=$r->request->getString('status');$reason=trim($r->request->getString('reason'));if(!in_array($status,['approved','rejected'],true) || ($status==='rejected' && mb_strlen($reason)<5) || mb_strlen($reason)>2000){throw $this->createAccessDeniedException();}$db->update('snvlt_report',['status'=>$status,'reason'=>$reason,'decided_by'=>$this->getUser()->getId()],['id'=>$id]);$a->log($this->getUser(),'report.decide',$id,['status'=>$status]);$a->notify($x['created_by'],'Décision sur votre rapport','app_reports');});return $this->redirectToRoute('app_reports');
 }
}
