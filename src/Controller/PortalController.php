<?php
namespace App\Controller;
use App\Service\{PrivateStorage,AuditService};
use App\Security\{HumanChallenge,AttemptGuard};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
final class PortalController extends AbstractController {
 #[Route('/',name:'app_portal',methods:['GET'])]
 #[Route('/portail',name:'app_portal_alias',methods:['GET'])]
 public function index(Request $r,Connection $db,HumanChallenge $human,\Symfony\Component\Translation\LocaleSwitcher $locales): Response {
  $locale=$r->query->getString('lang',$r->getPreferredLanguage(['fr','en'])??'fr');$r->setLocale(in_array($locale,['fr','en'],true)?$locale:'fr');$locales->setLocale($r->getLocale());
  $rows=[];$available=true;try{$rows=$db->fetchAllAssociative('SELECT * FROM snvlt_publication WHERE published=true ORDER BY created_at DESC LIMIT 100');}catch(\Doctrine\DBAL\Exception){$available=false;}
  $groups=['banner'=>[],'minister'=>[],'statistic'=>[],'content'=>[]];foreach($rows as $row){$key=in_array($row['kind'],['news','publication'],true)?'content':$row['kind'];$groups[$key][]=$row;}return $this->render('portal/index.html.twig',['groups'=>$groups,'rows'=>$rows,'available'=>$available,'question'=>$human->issue($r)]);
 }
 #[Route('/portail/reclamation',name:'app_complaint',methods:['POST'])]
 public function complaint(Request $r,Connection $db,HumanChallenge $human,AttemptGuard $guard,AuditService $audit): Response {
  if(!$this->isCsrfTokenValid('complaint',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
  $keys=$guard->keys('complaint:'.$r->request->getString('email'),$r->getClientIp()??'unknown');
  $name=trim($r->request->getString('name'));$email=trim($r->request->getString('email'));$body=trim($r->request->getString('body'));
  if($guard->remaining($keys)>0 || !$human->check($r) || !$name || mb_strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>180 || mb_strlen($body)<10 || mb_strlen($body)>5000){$guard->fail($keys);$this->addFlash('error','Vérifiez les champs et le contrôle anti-robot.');}else{
   $guard->fail($keys);$id=Uuid::v7()->toRfc4122();$db->insert('snvlt_complaint',['id'=>$id,'name'=>$name,'email'=>$email,'body'=>$body,'created_at'=>time()]);$audit->log(null,'complaint.submit',$id);$this->addFlash('success','Réclamation enregistrée.');
  }return $this->redirectToRoute('app_portal');
 }
 #[Route('/portail/document/{id}',name:'app_public_document',methods:['GET'])]
 public function document(string $id,Connection $db,PrivateStorage $s): Response {
  if(!Uuid::isValid($id)){throw $this->createNotFoundException();}$p=$db->fetchAssociative('SELECT * FROM snvlt_publication WHERE id=:id AND published=true',['id'=>$id]);if(!$p || !$p['file_name']){throw $this->createNotFoundException();}
  $r=new BinaryFileResponse($s->path($p['file_name']),200,['Content-Type'=>$p['mime'],'X-Content-Type-Options'=>'nosniff']);$r->setContentDisposition(str_starts_with($p['mime'],'image/')?'inline':'attachment','SNVLT-document.'.pathinfo($p['file_name'],PATHINFO_EXTENSION));return $r;
 }
 #[Route('/publications/gestion',name:'app_publications',methods:['GET','POST'])]
 #[IsGranted('ROLE_USER')]
 public function manage(Request $r,Connection $db,PrivateStorage $storage,AuditService $audit): Response {
  if(!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_EDITEUR')){throw $this->createAccessDeniedException();}
  if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('publication',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}$file=null;
   try{
    $id=$r->request->getString('id');$title=trim($r->request->getString('title'));$body=trim($r->request->getString('body'));$kind=$r->request->getString('kind');
    if(!$title || mb_strlen($title)>180 || mb_strlen($body)>30000 || !in_array($kind,['news','publication','minister','banner','statistic'],true) || ($id && !Uuid::isValid($id))){throw new \InvalidArgumentException('Publication invalide.');}
    $old=null;if($id){$old=$db->fetchAssociative('SELECT * FROM snvlt_publication WHERE id=:id',['id'=>$id]);if(!$old || (!$this->isGranted('ROLE_ADMIN') && $old['created_by']!==$this->getUser()->getId())){throw $this->createAccessDeniedException();}}
    $upload=$r->files->get('file');if($upload instanceof \Symfony\Component\HttpFoundation\File\UploadedFile){$file=$storage->save($upload,'publication');}
    if($kind==='banner' && !str_starts_with($file['mime']??$old['mime']??'','image/')){throw new \InvalidArgumentException('Une bannière nécessite une image.');}
    $row=['title'=>$title,'body'=>$body,'kind'=>$kind,'published'=>$r->request->getString('published')==='1'?'true':'false'];if($file){$row['file_name']=$file['name'];$row['mime']=$file['mime'];}
    if($id){$db->update('snvlt_publication',$row,['id'=>$id]);}else{$id=Uuid::v7()->toRfc4122();$row+=['id'=>$id,'created_by'=>$this->getUser()->getId(),'created_at'=>time()];$db->insert('snvlt_publication',$row);}
    if($file && $old && $old['file_name']){$storage->remove($old['file_name']);}$audit->log($this->getUser(),'publication.save',$id);$this->addFlash('success','Publication enregistrée.');
   }catch(\InvalidArgumentException $e){if($file){$storage->remove($file['name']);}$this->addFlash('error',$e->getMessage());}catch(\Throwable $e){if($file){$storage->remove($file['name']);}throw $e;}return $this->redirectToRoute('app_publications');
  }
  $edit=null;$id=$r->query->getString('edit');if($id){if(!Uuid::isValid($id)){throw $this->createNotFoundException();}$edit=$db->fetchAssociative('SELECT * FROM snvlt_publication WHERE id=:id',['id'=>$id]);if(!$edit || (!$this->isGranted('ROLE_ADMIN') && $edit['created_by']!==$this->getUser()->getId())){throw $this->createAccessDeniedException();}}
  $sql='SELECT * FROM snvlt_publication';$params=[];if(!$this->isGranted('ROLE_ADMIN')){$sql.=' WHERE created_by=:u';$params['u']=$this->getUser()->getId();}
  return $this->render('portal/manage.html.twig',['rows'=>$db->fetchAllAssociative($sql.' ORDER BY created_at DESC LIMIT 200',$params),'edit'=>$edit]);
 }
 #[Route('/admin/reclamations',name:'admin_complaints',methods:['GET','POST'])]
 #[IsGranted('ROLE_ADMIN')]
 public function complaints(Request $r,Connection $db,AuditService $a): Response {
  if($r->isMethod('POST')){if(!$this->isCsrfTokenValid('complaint_status',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}$id=$r->request->getString('id');$status=$r->request->getString('status');if(!Uuid::isValid($id) || !in_array($status,['new','processing','closed'],true)){throw $this->createAccessDeniedException();}$db->update('snvlt_complaint',['status'=>$status],['id'=>$id]);$a->log($this->getUser(),'complaint.status',$id,['status'=>$status]);return $this->redirectToRoute('admin_complaints');}
  return $this->render('portal/complaints.html.twig',['rows'=>$db->fetchAllAssociative('SELECT * FROM snvlt_complaint ORDER BY created_at DESC LIMIT 200')]);
 }
}
