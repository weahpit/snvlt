<?php
namespace App\Controller;
use App\Service\{ReferenceService,ScopeService,PermissionService,AuditService,PrivateStorage};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_USER')]
final class ReferenceController extends AbstractController {
 private function access(PermissionService $p,ScopeService $s,string $action): void {
  $u=$this->getUser();if($s->admin($u)){return;}
  if($this->isGranted('ROLE_GESTIONNAIRE') || $s->delegated($u,'references')){return;}
  if(!$p->canRoute($u,'app_references',$action)){throw $this->createAccessDeniedException();}
 }
 #[Route('/references',name:'app_references',defaults:['_snvlt_label'=>'Références','_snvlt_catalog'=>true],methods:['GET'])]
 public function index(ReferenceService $s,PermissionService $p,ScopeService $scope): Response {$this->access($p,$scope,'lecture');return $this->render('references/index.html.twig',['definitions'=>$s->definitions()]);}
 #[Route('/references/{kind}',name:'app_reference_list',methods:['GET','POST'])]
 public function list(string $kind,Request $r,ReferenceService $s,ScopeService $scope,PermissionService $p,AuditService $audit,PrivateStorage $storage): Response {
  $this->access($p,$scope,$r->isMethod('POST')?'ecriture':'lecture');$def=$s->definition($kind);
  if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('reference_'.$kind,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}$file=null;
   try{$id=$r->request->getString('id')?:null;$input=$r->request->all('fields');$upload=$r->files->get('logo');if(isset($def['fields']['logo'])){if($id){$input['logo']=$s->get($this->getUser(),$kind,$id)['fields']['logo'];}else{$input['logo']='';}if($upload instanceof \Symfony\Component\HttpFoundation\File\UploadedFile){$file=$storage->save($upload,'photo');$input['logo']=$file['name'];}}
    $id=$s->save($this->getUser(),$kind,$input,$r->request->getString('organization'),$id);$audit->log($this->getUser(),'reference.save',$kind.':'.$id);$this->addFlash('success','Référence enregistrée.');
   }catch(\InvalidArgumentException $e){if($file){$storage->remove($file['name']);}$this->addFlash('error',$e->getMessage());}catch(\Throwable $e){if($file){$storage->remove($file['name']);}throw $e;}return $this->redirectToRoute('app_reference_list',['kind'=>$kind]);
  }
  $edit=null;$id=$r->query->getString('edit');if($id){$edit=$s->get($this->getUser(),$kind,$id);}
  $choices=[];foreach($def['fields'] as $k=>$field){if($field['type']==='relation'){$choices[$k]=$s->rows($this->getUser(),$field['target']);}}
  $write=$scope->admin($this->getUser()) || $this->isGranted('ROLE_GESTIONNAIRE') || $scope->delegated($this->getUser(),'references') || $p->canRoute($this->getUser(),'app_references','ecriture');
  return $this->render('references/list.html.twig',['kind'=>$kind,'definition'=>$def,'definitions'=>$s->definitions(),'rows'=>$s->rows($this->getUser(),$kind),'organizations'=>$scope->organizations($this->getUser()),'choices'=>$choices,'edit'=>$edit,'write'=>$write,'print'=>false]);
 }
 #[Route('/references/{kind}/imprimer',name:'app_reference_print',methods:['GET'])]
 public function print(string $kind,ReferenceService $s,PermissionService $p,ScopeService $scope): Response {$this->access($p,$scope,'impression');return $this->render('references/print.html.twig',['definition'=>$s->definition($kind),'rows'=>$s->rows($this->getUser(),$kind)]);}
 #[Route('/references/{kind}/{id}/supprimer',name:'app_reference_delete',methods:['POST'])]
 public function delete(string $kind,string $id,Request $r,ReferenceService $s,PermissionService $p,ScopeService $scope,AuditService $a): Response {
  $this->access($p,$scope,'suppression');if(!$this->isCsrfTokenValid('reference_delete_'.$id,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}try{$s->delete($this->getUser(),$kind,$id);$a->log($this->getUser(),'reference.delete',$kind.':'.$id);$this->addFlash('success','Référence supprimée.');}catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}return $this->redirectToRoute('app_reference_list',['kind'=>$kind]);
 }
 #[Route('/references/{kind}/{id}/logo',name:'app_reference_logo',methods:['GET'])]
 public function logo(string $kind,string $id,ReferenceService $s,PermissionService $p,ScopeService $scope,PrivateStorage $storage): Response {$this->access($p,$scope,'lecture');$r=$s->get($this->getUser(),$kind,$id);if(empty($r['fields']['logo'])){throw $this->createNotFoundException();}return new BinaryFileResponse($storage->path($r['fields']['logo']),200,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);}

 #[Route('/references/{kind}/csv/modele',name:'app_reference_csv_model',methods:['GET'])]
 public function csvModel(string $kind,\App\Service\ReferenceCsvImport $csv,PermissionService $p,ScopeService $scope): Response {
  $this->access($p,$scope,'ecriture');return new Response($csv->model($kind),200,['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>'attachment; filename="modele-'.$kind.'.csv"','X-Content-Type-Options'=>'nosniff']);
 }
 #[Route('/references/{kind}/csv/importer',name:'app_reference_csv_import',methods:['POST'])]
 public function csvImport(string $kind,Request $r,\App\Service\ReferenceCsvImport $csv,PermissionService $p,ScopeService $scope): Response {
  $this->access($p,$scope,'ecriture');if(!$this->isCsrfTokenValid('csv_'.$kind,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
  $file=$r->files->get('csv');try{if(!$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile){throw new \InvalidArgumentException('Sélectionnez un fichier CSV.');}$result=$csv->import($this->getUser(),$kind,$r->request->getString('organization'),$file,$r->request->getString('mode','create'));$this->addFlash('success','Import terminé : '.$result['created'].' création(s), '.$result['updated'].' mise(s) à jour.');}catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}
  return $this->redirectToRoute('app_reference_list',['kind'=>$kind]);
 }
}
