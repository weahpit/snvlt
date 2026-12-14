<?php
namespace App\Controller;
use App\Entity\User;
use App\Service\{SystemSettings,AuditService,PrivateStorage,ScopeService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_ADMIN')]
final class SystemAdminController extends AbstractController {
 private function csrf(Request $r,string $key): void {if(!$this->isCsrfTokenValid($key,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}}
 #[Route('/admin/systeme',name:'admin_system',methods:['GET','POST'])]
 public function system(Request $r,SystemSettings $s,AuditService $audit): Response {
  if($r->isMethod('POST')){$this->csrf($r,'system');$idle=$r->request->getInt('idle_minutes');$footer=trim($r->request->getString('footer'));if($idle<1 || $idle>1440 || mb_strlen($footer)>400){$this->addFlash('error','Options invalides.');}else{$s->set('idle_minutes',(string)$idle);$s->set('ministry_footer',$footer);$audit->log($this->getUser(),'settings.update','system');$this->addFlash('success','Options enregistrées.');}return $this->redirectToRoute('admin_system');}
  return $this->render('admin/system.html.twig',['idle'=>$s->get('idle_minutes','30'),'maintenance'=>$s->get('maintenance','0'),'footer'=>$s->get('ministry_footer')]);
 }
 #[Route('/admin/systeme/maintenance',name:'admin_maintenance',methods:['POST'])]
 #[IsGranted('ROLE_SUPER_ADMIN')]
 public function maintenance(Request $r,SystemSettings $s,AuditService $audit): Response {$this->csrf($r,'maintenance');$v=$r->request->getString('maintenance')==='1'?'1':'0';$s->set('maintenance',$v);$audit->log($this->getUser(),'system.maintenance',$v);return $this->redirectToRoute('admin_system');}
 #[Route('/admin/organisations',name:'admin_organizations',methods:['GET','POST'])]
 public function organizations(Request $r,Connection $db,AuditService $audit): Response {
  if($r->isMethod('POST')){$this->csrf($r,'organization');
   try{$id=$r->request->getString('id');$name=trim($r->request->getString('name'));$operator=$r->request->getString('operator');$activities=$r->request->all('activities');foreach($activities as $activity){if(!in_array($activity,User::OPERATORS,true)){throw new \InvalidArgumentException('Activité inconnue.');}}$activities=array_values(array_unique($activities));$parent=$r->request->getString('parent')?:null;
    if(!$name || mb_strlen($name)>180 || !in_array($operator,User::OPERATORS,true) || ($id && !Uuid::isValid($id)) || ($parent && !Uuid::isValid($parent))){throw new \InvalidArgumentException('Organisation invalide.');}
    $db->transactional(function()use($db,$id,$name,$operator,$parent,$activities):void {
     $db->executeQuery('SELECT pg_advisory_xact_lock(9374205)')->fetchOne();$seen=[];$cursor=$parent;
     while($cursor){if($cursor===$id || isset($seen[$cursor]) || count($seen)>20){throw new \InvalidArgumentException('Hiérarchie cyclique ou trop profonde.');}$seen[$cursor]=true;$o=$db->fetchAssociative('SELECT parent_id FROM snvlt_organization WHERE id=:id',['id'=>$cursor]);if(!$o){throw new \InvalidArgumentException('Parent inconnu.');}$cursor=$o['parent_id'];}
     if($db->fetchOne('SELECT id FROM snvlt_organization WHERE name=:n AND operator_key=:o AND id<>:id',['n'=>$name,'o'=>$operator,'id'=>$id?:Uuid::v7()->toRfc4122()])){throw new \InvalidArgumentException('Organisation déjà enregistrée.');}
     $row=['name'=>$name,'operator_key'=>$operator,'parent_id'=>$parent,'activities'=>json_encode($activities,JSON_THROW_ON_ERROR)];if($id){if(!$db->fetchOne('SELECT id FROM snvlt_organization WHERE id=:id',['id'=>$id])){throw new \InvalidArgumentException('Organisation inconnue.');}$db->update('snvlt_organization',$row,['id'=>$id]);$db->executeStatement('UPDATE app_user SET structure_name=:n,operator_key=:o WHERE organization_id=:id',['n'=>$name,'o'=>$operator,'id'=>$id]);}else{$row['id']=Uuid::v7()->toRfc4122();$db->insert('snvlt_organization',$row);}
    });$audit->log($this->getUser(),'organization.save',$id?:$name);$this->addFlash('success','Organisation enregistrée.');
   }catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}return $this->redirectToRoute('admin_organizations');
  }
  $edit=null;$id=$r->query->getString('edit');if($id){if(!Uuid::isValid($id)){throw $this->createNotFoundException();}$edit=$db->fetchAssociative('SELECT * FROM snvlt_organization WHERE id=:id',['id'=>$id]);if($edit){$edit['activity_list']=json_decode($edit['activities'],true,512,JSON_THROW_ON_ERROR);}}
  return $this->render('admin/organizations.html.twig',['rows'=>$db->fetchAllAssociative('SELECT o.*,p.name AS parent_name,u.display_name AS manager_name FROM snvlt_organization o LEFT JOIN snvlt_organization p ON p.id=o.parent_id LEFT JOIN app_user u ON u.id=o.manager_id ORDER BY o.name'),'operators'=>User::OPERATORS,'edit'=>$edit]);
 }
 #[Route('/admin/journaux',name:'admin_audit',methods:['GET'])]
 public function logs(Request $r,Connection $db): Response {
  $q=mb_substr(trim($r->query->getString('q')),0,80);$page=max(1,$r->query->getInt('page',1));$params=['q'=>'%'.$q.'%'];$where='WHERE a.action ILIKE :q OR a.resource ILIKE :q';
  return $this->render('admin/audit.html.twig',['rows'=>$db->fetchAllAssociative('SELECT a.*,u.display_name FROM snvlt_audit a LEFT JOIN app_user u ON u.id=a.user_id '.$where.' ORDER BY a.created_at DESC LIMIT 100 OFFSET '.(($page-1)*100),$params),'q'=>$q,'page'=>$page]);
 }
 #[Route('/admin/presence',name:'admin_presence',methods:['GET'])]
 public function presence(Connection $db,SystemSettings $s): Response {$idle=max(1,(int)$s->get('idle_minutes','30'))*60;return $this->render('admin/presence.html.twig',['rows'=>$db->fetchAllAssociative("SELECT u.id,u.display_name,u.email,u.active,MAX(CASE WHEN s.revoked=false THEN s.last_activity ELSE 0 END) AS seen FROM app_user u LEFT JOIN snvlt_session s ON s.user_id=u.id GROUP BY u.id ORDER BY u.display_name"),'now'=>time(),'idle'=>$idle]);}
 #[Route('/admin/presence/{id}/revoquer',name:'admin_session_revoke',methods:['POST'])]
 public function revoke(string $id,Request $r,Connection $db,AuditService $audit): Response {
  $this->csrf($r,'revoke_'.$id);if(!Uuid::isValid($id)){throw $this->createNotFoundException();}$u=$db->fetchAssociative('SELECT roles FROM app_user WHERE id=:id',['id'=>$id]);if(!$u){throw $this->createNotFoundException();}
  if(array_intersect(['ROLE_ADMIN','ROLE_SUPER_ADMIN'],json_decode($u['roles'],true)) && !$this->isGranted('ROLE_SUPER_ADMIN')){throw $this->createAccessDeniedException();}
  $db->executeStatement('UPDATE snvlt_session SET revoked=true WHERE user_id=:u',['u'=>$id]);$audit->log($this->getUser(),'session.revoke',$id);return $this->redirectToRoute('admin_presence');
 }
 #[Route('/admin/delegations',name:'admin_delegations',methods:['GET','POST'])]
 #[IsGranted('ROLE_SUPER_ADMIN')]
 public function delegation(Request $r,Connection $db,AuditService $audit): Response {
  if($r->isMethod('POST')){$this->csrf($r,'delegation');$id=$r->request->getString('user');$cap=$r->request->getString('capability');$days=$r->request->getInt('days');
   if(!Uuid::isValid($id) || !$db->fetchOne('SELECT id FROM app_user WHERE id=:id',['id'=>$id]) || !in_array($cap,['operator_intervention','references'],true) || $days<0 || $days>365){throw $this->createAccessDeniedException();}
   if($days===0){$db->delete('snvlt_delegation',['user_id'=>$id,'capability'=>$cap]);}else{$db->executeStatement('INSERT INTO snvlt_delegation(id,user_id,capability,expires_at,granted_by) VALUES(:id,:u,:c,:e,:a) ON CONFLICT(user_id,capability) DO UPDATE SET expires_at=EXCLUDED.expires_at,granted_by=EXCLUDED.granted_by',['id'=>Uuid::v7()->toRfc4122(),'u'=>$id,'c'=>$cap,'e'=>time()+$days*86400,'a'=>$this->getUser()->getId()]);}
   $audit->log($this->getUser(),'delegation.save',$id,['capability'=>$cap,'days'=>$days]);return $this->redirectToRoute('admin_delegations');
  }return $this->render('admin/delegations.html.twig',['users'=>$db->fetchAllAssociative('SELECT id,display_name FROM app_user ORDER BY display_name'),'rows'=>$db->fetchAllAssociative('SELECT d.*,u.display_name FROM snvlt_delegation d JOIN app_user u ON u.id=d.user_id ORDER BY expires_at DESC')]);
 }
 #[Route('/admin/apk',name:'admin_apk',methods:['GET','POST'])]
 public function apk(Request $r,Connection $db,PrivateStorage $storage,AuditService $audit): Response {
  if($r->isMethod('POST')){$this->csrf($r,'apk');$file=null;
   try{$v=trim($r->request->getString('version'));$f=$r->files->get('apk');if(!$v || mb_strlen($v)>40 || !$f instanceof \Symfony\Component\HttpFoundation\File\UploadedFile){throw new \InvalidArgumentException('Version et fichier APK requis.');}
    if($db->fetchOne('SELECT id FROM snvlt_apk WHERE version=:v',['v'=>$v])){throw new \InvalidArgumentException('Version déjà enregistrée.');}$file=$storage->save($f,'apk');
    $db->transactional(function()use($db,$file,$v):void{$db->executeQuery('SELECT pg_advisory_xact_lock(9374206)')->fetchOne();$db->executeStatement('UPDATE snvlt_apk SET active=false WHERE active=true');$db->insert('snvlt_apk',['id'=>Uuid::v7()->toRfc4122(),'version'=>$v,'file_name'=>$file['name'],'sha256'=>$file['sha256'],'active'=>'true','created_by'=>$this->getUser()->getId(),'created_at'=>time()]);});$audit->log($this->getUser(),'apk.upload',$v);$this->addFlash('success','APK enregistré et activé.');
   }catch(\InvalidArgumentException $e){if($file){$storage->remove($file['name']);}$this->addFlash('error',$e->getMessage());}catch(\Throwable $e){if($file){$storage->remove($file['name']);}throw $e;}return $this->redirectToRoute('admin_apk');
  }return $this->render('admin/apk.html.twig',['rows'=>$db->fetchAllAssociative('SELECT * FROM snvlt_apk ORDER BY created_at DESC')]);
 }
 #[Route('/admin/apk/{id}/activer',name:'admin_apk_activate',methods:['POST'])]
 public function activate(string $id,Request $r,Connection $db,AuditService $a): Response {$this->csrf($r,'apk_'.$id);if(!Uuid::isValid($id) || !$db->fetchOne('SELECT id FROM snvlt_apk WHERE id=:id',['id'=>$id])){throw $this->createNotFoundException();}$db->transactional(function()use($db,$id):void{$db->executeQuery('SELECT pg_advisory_xact_lock(9374206)')->fetchOne();$db->executeStatement('UPDATE snvlt_apk SET active=false WHERE active=true');$db->update('snvlt_apk',['active'=>'true'],['id'=>$id]);});$a->log($this->getUser(),'apk.activate',$id);return $this->redirectToRoute('admin_apk');}
}
