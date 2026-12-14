<?php
namespace App\Controller;
use App\Service\{ExerciseService,ScopeService,AuditService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_USER')]
final class ObserverAlertController extends AbstractController {
 #[Route('/alertes',name:'app_alerts',methods:['GET','POST'])]
 public function alerts(Request $r,Connection $db,ExerciseService $e,ScopeService $scope,AuditService $a): Response {
  $u=$this->getUser();if(!$u->getOrganizationId()){throw $this->createAccessDeniedException('Organisation requise.');}
  if($r->isMethod('POST')){if(!$this->isCsrfTokenValid('alert',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}$body=trim($r->request->getString('body'));if(mb_strlen($body)<10 || mb_strlen($body)>5000){$this->addFlash('error','Alerte : 10 à 5000 caractères requis.');}else{
   $id=Uuid::v7()->toRfc4122();$db->insert('snvlt_operation',['id'=>$id,'exercise_id'=>$e->requireId($u),'organization_id'=>$u->getOrganizationId(),'kind'=>'alert','reference'=>'ALERTE-'.substr($id,0,18),'description'=>$body,'quantity'=>'0','created_by'=>$u->getId(),'created_at'=>time()]);$a->log($u,'alert.submit',$id);
   $parent=$db->fetchOne('SELECT parent_id FROM snvlt_organization WHERE id=:id',['id'=>$u->getOrganizationId()]);if($parent){$manager=$db->fetchOne('SELECT manager_id FROM snvlt_organization WHERE id=:id',['id'=>$parent]);if($manager){$a->notify($manager,'Nouvelle alerte dans votre périmètre','app_operations');}}$this->addFlash('success','Alerte transmise.');}return $this->redirectToRoute('app_alerts');
  }return $this->render('operations/alerts.html.twig');
 }
}
