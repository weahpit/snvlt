<?php
namespace App\Controller;
use App\Service\{ExerciseService,AuditService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_USER')]
final class ExerciseController extends AbstractController {
 #[Route('/exercices/choisir',name:'app_exercise_choose',methods:['GET'])]
 public function choose(ExerciseService $s): Response {return $this->render('system/exercises.html.twig',['exercises'=>$s->allowed($this->getUser()),'manage'=>false]);}
 #[Route('/exercices/choisir',name:'app_exercise_select',methods:['POST'])]
 public function select(Request $r,ExerciseService $s,AuditService $audit): Response {if(!$this->isCsrfTokenValid('exercise',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}$id=$r->request->getString('id');$s->select($this->getUser(),$id);$audit->log($this->getUser(),'exercise.switch',$id);return $this->redirectToRoute('app_dashboard');}
 #[Route('/admin/exercices',name:'admin_exercises',methods:['GET'])]
 #[IsGranted('ROLE_SUPER_ADMIN')]
 public function index(Connection $db): Response {return $this->render('system/exercises.html.twig',['exercises'=>$db->fetchAllAssociative('SELECT * FROM snvlt_exercise ORDER BY year DESC'),'manage'=>true]);}
 #[Route('/admin/exercices/creer',name:'admin_exercise_create',methods:['POST'])]
 #[IsGranted('ROLE_SUPER_ADMIN')]
 public function create(Request $r,ExerciseService $s,AuditService $audit): Response {
  if(!$this->isCsrfTokenValid('exercise',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
  try{$s->create($r->request->getInt('year'));$audit->log($this->getUser(),'exercise.create',(string)$r->request->getInt('year'));$this->addFlash('success','Nouvel exercice ouvert, précédent clôturé.');}catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}return $this->redirectToRoute('admin_exercises');
 }
 #[Route('/admin/exercices/prolonger',name:'admin_exercise_extend',methods:['POST'])]
 #[IsGranted('ROLE_SUPER_ADMIN')]
 public function extend(Request $r,ExerciseService $s,AuditService $audit): Response {
  if(!$this->isCsrfTokenValid('exercise',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
  try{$s->extend($r->request->getString('id'),$r->request->getString('date'));$audit->log($this->getUser(),'exercise.extend',$r->request->getString('id'),['date'=>$r->request->getString('date')]);$this->addFlash('success','Prolongation enregistrée.');}catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}return $this->redirectToRoute('admin_exercises');
 }

 #[Route('/admin/exercices/cloturer',name:'admin_exercise_close',methods:['POST'])]
 #[IsGranted('ROLE_SUPER_ADMIN')]
 public function close(Request $r,Connection $db,AuditService $a): Response {
  if(!$this->isCsrfTokenValid('exercise',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}$id=$r->request->getString('id');if(!\Symfony\Component\Uid\Uuid::isValid($id)){throw $this->createNotFoundException();}
  $db->transactional(function()use($db,$id,$a):void{$db->executeQuery('SELECT pg_advisory_xact_lock(9374204)')->fetchOne();$db->update('snvlt_exercise',['closed'=>'true'],['id'=>$id]);$a->log($this->getUser(),'exercise.close',$id);});$this->addFlash('success','Exercice clôturé.');return $this->redirectToRoute('admin_exercises');
 }
}
