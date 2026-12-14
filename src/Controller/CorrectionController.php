<?php
namespace App\Controller;
use App\Service\{ScopeService,ExerciseService,AuditService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_ADMIN')]
final class CorrectionController extends AbstractController {
 #[Route('/admin/corrections',name:'admin_corrections',methods:['GET','POST'])]
 public function index(Request $r,Connection $db,ScopeService $scope,ExerciseService $exercises,AuditService $audit): Response {
  if(!$scope->delegated($this->getUser(),'operator_intervention')){throw $this->createAccessDeniedException('Délégation temporaire requise.');}
  if($r->isMethod('POST')){if(!$this->isCsrfTokenValid('correction',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
   try{$id=$r->request->getString('id');$field=$r->request->getString('field');$value=trim($r->request->getString('value'));$reason=trim($r->request->getString('reason'));
    if(!Uuid::isValid($id) || !in_array($field,['description','quantity','reason'],true) || mb_strlen($reason)<10 || mb_strlen($reason)>2000 || mb_strlen($value)>5000 || ($field==='quantity' && (!is_numeric($value) || (float)$value<0 || (float)$value>999999999999))){throw new \InvalidArgumentException('Correction invalide ; motif explicite requis.');}
    $db->transactional(function()use($db,$id,$field,$value,$reason,$scope,$exercises,$audit):void{
     $old=$db->fetchAssociative('SELECT * FROM snvlt_operation WHERE id=:id AND exercise_id=:e FOR UPDATE',['id'=>$id,'e'=>$exercises->requireId($this->getUser())]);if(!$old){throw new \InvalidArgumentException('Déclaration inconnue dans cet exercice.');}$scope->assertOrganization($this->getUser(),$old['organization_id']);$db->update('snvlt_operation',[$field=>$value],['id'=>$id]);$audit->log($this->getUser(),'correction.apply',$id,['field'=>$field,'before'=>$old[$field],'after'=>$value,'reason'=>$reason]);
    });$this->addFlash('success','Correction appliquée et historisée.');
   }catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}return $this->redirectToRoute('admin_corrections');
  }return $this->render('admin/corrections.html.twig');
 }
}
