<?php
namespace App\Controller;
use App\Entity\User;
use App\Service\{AdministrationService, PermissionService, MenuService};
use App\Security\PasswordPolicy;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_ADMIN')]
final class AdministrationController extends AbstractController
{
    private function csrf(Request $r,string $key): void { if (!$this->isCsrfTokenValid($key,$r->request->getString('_token'))) { throw $this->createAccessDeniedException(); } }
    private function id(string $id): void { if (!Uuid::isValid($id)) { throw $this->createNotFoundException(); } }
    #[Route('/admin/menus',name: 'admin_menus',methods: ['GET'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function menus(Request $r,Connection $db,MenuService $menus): Response
    {
        $edit=null;$id=$r->query->getString('edit');if ($id) { $this->id($id);$edit=$db->fetchAssociative('SELECT * FROM app_menu WHERE id=:id',['id'=>$id]);if (!$edit) { throw $this->createNotFoundException(); } }
        return $this->render('admin/menus.html.twig',['menus'=>$db->fetchAllAssociative('SELECT m.*, p.name AS parent_name FROM app_menu m LEFT JOIN app_menu p ON p.id=m.parent_id ORDER BY m.position,m.name'),'routes'=>$menus->availableRoutes(),'icons'=>MenuService::ICONS,'edit'=>$edit]);
    }
    #[Route('/admin/menus/enregistrer',name: 'admin_menu_save',methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function saveMenu(Request $r,AdministrationService $service,\App\Service\PrivateStorage $storage,\App\Service\SystemSettings $settings,Connection $db): Response
    {
        $this->csrf($r,'menu');$file=null;try {$upload=$r->files->get('icon_png');if($upload instanceof \Symfony\Component\HttpFoundation\File\UploadedFile){if($upload->getSize()>1048576 || $upload->getMimeType()!=='image/png' || $r->request->getString('reset_icon')==='1'){throw new \InvalidArgumentException('PNG uniquement, 1 Mo maximum ; import et réinitialisation exclusifs.');}$dim=@getimagesize($upload->getPathname());if(!$dim || $dim[0]>512 || $dim[1]>512){throw new \InvalidArgumentException('Icône : 512 × 512 pixels maximum.');}$file=$storage->save($upload,'photo');}$db->transactional(function()use($service,$r,$file,$settings){$id=$service->saveMenu($this->getUser(),['name'=>$r->request->getString('name'),'icon'=>$r->request->getString('icon'),'parent_id'=>$r->request->getString('parent_id'),'classname'=>$r->request->getString('classname'),'position'=>$r->request->getString('position')],$r->request->getString('id')?:null);if($file){$settings->set('menu_icon_'.$id,$file['name']);}if($r->request->getString('reset_icon')==='1'){$settings->set('menu_icon_'.$id,'');}});$this->addFlash('success','Menu enregistré.'); } catch (\InvalidArgumentException $e) {if($file){$storage->remove($file['name']);}$this->addFlash('error',$e->getMessage()); }catch(\Throwable $e){if($file){$storage->remove($file['name']);}throw $e;}return $this->redirectToRoute('admin_menus');
    }
    #[Route('/admin/menus/{id}/supprimer',name: 'admin_menu_delete',methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function deleteMenu(string $id,Request $r,AdministrationService $service): Response
    {
        $this->csrf($r,'delete_menu_'.$id);try { $service->deleteMenu($this->getUser(),$id);$this->addFlash('success','Menu supprimé.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('admin_menus');
    }
    #[Route('/admin/groupes',name: 'admin_groups',methods: ['GET'])]
    public function groups(Connection $db): Response
    { return $this->render('admin/groups.html.twig',['groups'=>$db->fetchAllAssociative('SELECT g.*,p.name AS parent_name,u.display_name AS owner_name FROM system_group g LEFT JOIN system_group p ON p.id=g.parent_id LEFT JOIN app_user u ON u.id=g.owner_id ORDER BY g.system DESC,g.name')]); }
    #[Route('/admin/groupes/creer',name: 'admin_group_create',methods: ['POST'])]
    public function createGroup(Request $r,AdministrationService $service): Response
    { $this->csrf($r,'group');try { $service->createGroup($this->getUser(),$r->request->getString('name'),null);$this->addFlash('success','Groupe système créé.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('admin_groups'); }
    #[Route('/admin/groupes/{id}/renommer',name: 'admin_group_rename',methods: ['POST'])]
    public function renameGroup(string $id,Request $r,AdministrationService $service): Response
    { $this->csrf($r,'rename_group_'.$id);try { $service->renameGroup($this->getUser(),$id,$r->request->getString('name'));$this->addFlash('success','Groupe renommé.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('admin_groups'); }
    #[Route('/admin/groupes/{id}/supprimer',name: 'admin_group_delete',methods: ['POST'])]
    public function deleteGroup(string $id,Request $r,AdministrationService $service): Response
    { $this->csrf($r,'delete_group_'.$id);try { $service->deleteGroup($this->getUser(),$id);$this->addFlash('success','Groupe supprimé.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('admin_groups'); }
    #[Route('/admin/groupes/{id}/permissions',name: 'admin_permissions',methods: ['GET'])]
    public function permissions(string $id,Connection $db,PermissionService $permissions): Response
    {
        $this->id($id);$g=$db->fetchAssociative('SELECT * FROM system_group WHERE id=:id',['id'=>$id]);if (!$g) { throw $this->createNotFoundException(); }
        $menus=$db->fetchAllAssociative('SELECT * FROM app_menu ORDER BY position,name');foreach ($menus as &$m) { $m['effective']=$permissions->effective($id,$m['id']);$m['ceiling']=15;if (!filter_var($g['system'],FILTER_VALIDATE_BOOL)) { $ownerGroup=$db->fetchOne('SELECT group_id FROM app_user WHERE id=:u',['u'=>$g['owner_id']]);$m['ceiling']=$ownerGroup ? $permissions->effective($g['parent_id'],$m['id']) & $permissions->effective($ownerGroup,$m['id']) : 0; } }
        return $this->render('admin/permissions.html.twig',['group'=>$g,'menus'=>$menus,'actions'=>PermissionService::ACTIONS,'target'=>'admin_permissions_save','back'=>'admin_groups','system'=>filter_var($g['system'],FILTER_VALIDATE_BOOL)]);
    }
    #[Route('/admin/groupes/{id}/permissions',name: 'admin_permissions_save',methods: ['POST'])]
    public function savePermissions(string $id,Request $r,AdministrationService $service): Response
    { $this->id($id);$this->csrf($r,'permissions_'.$id);try { $service->savePermissions($this->getUser(),$id,$r->request->all('permissions'),$r->request->getString('reset')==='1');$this->addFlash('success','Permissions enregistrées.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('admin_permissions',['id'=>$id]); }
    #[Route('/admin/utilisateurs',name: 'admin_users',methods: ['GET'])]
    public function users(Request $r,Connection $db,EntityManagerInterface $em): Response
    {
        $edit=null;$id=$r->query->getString('edit');if ($id) { $this->id($id);$edit=$em->find(User::class,$id);if (!$edit || (array_intersect(['ROLE_ADMIN','ROLE_SUPER_ADMIN'],$edit->getRoles()) && !$this->isGranted('ROLE_SUPER_ADMIN'))) { throw $this->createNotFoundException(); } }
        $filterOperator=$r->query->getString('filter_operator');$filterOrganization=$r->query->getString('filter_organization');if($filterOperator!=='' && !in_array($filterOperator,User::OPERATORS,true)){throw $this->createNotFoundException();}if($filterOrganization!=='' && !Uuid::isValid($filterOrganization)){throw $this->createNotFoundException();}$orgs=$db->fetchAllAssociative('SELECT * FROM snvlt_organization WHERE active=true ORDER BY name');$orgs=array_values(array_filter($orgs,fn($o)=>$filterOperator==='' || $o['operator_key']===$filterOperator));if($filterOrganization!=='' && !in_array($filterOrganization,array_column($orgs,'id'),true)){throw $this->createNotFoundException();}$allUsers=$db->fetchAllAssociative('SELECT u.id,u.display_name,u.email,u.operator_key,u.structure_name,u.organization_id,g.name AS group_name,u.roles FROM app_user u LEFT JOIN system_group g ON g.id=u.group_id ORDER BY u.display_name');$filtered=array_values(array_filter($allUsers,fn($u)=>($filterOperator==='' || $u['operator_key']===$filterOperator) && ($filterOrganization==='' || $u['organization_id']===$filterOrganization)));
        foreach($filtered as $i=>$listed){$filtered[$i]['role_list']=json_decode($listed['roles'],true,512,JSON_THROW_ON_ERROR);}
        return $this->render('admin/users.html.twig',['filter_operator'=>$filterOperator,'filter_organization'=>$filterOrganization,'users'=>$filtered,'groups'=>$db->fetchAllAssociative('SELECT id,name FROM system_group WHERE system=true ORDER BY name'),'operators'=>User::OPERATORS,'organizations'=>$orgs,'edit'=>$edit]);
    }
    #[Route('/admin/utilisateurs/enregistrer',name:'admin_user_save',methods:['POST'])]
    public function saveUser(Request $r,EntityManagerInterface $em,Connection $db,PasswordPolicy $policy,UserPasswordHasherInterface $hasher): Response
    {
        $this->csrf($r,'user');
        try {
            $db->beginTransaction();$db->executeQuery('SELECT pg_advisory_xact_lock(9374202)')->fetchOne();
            $id=$r->request->getString('id');$u=new User();
            if($id){$this->id($id);$u=$em->find(User::class,$id);if(!$u){throw $this->createNotFoundException();}
                if(array_intersect(['ROLE_ADMIN','ROLE_SUPER_ADMIN'],$u->getRoles()) && !$this->isGranted('ROLE_SUPER_ADMIN')){throw $this->createAccessDeniedException();}}
            $email=mb_strtolower(trim($r->request->getString('email')));$first=trim($r->request->getString('first'));$last=trim($r->request->getString('last'));$mobile=trim($r->request->getString('mobile'));$oid=$r->request->getString('organization_id');$groupId=$r->request->getString('group_id');$roles=$r->request->all('roles');$allowed=['ROLE_STRUCTURE_MANAGER','ROLE_ADMIN','ROLE_SUPER_ADMIN','ROLE_EDITEUR','ROLE_GESTIONNAIRE','ROLE_USER'];foreach($roles as $role){if(!is_string($role) || !in_array($role,$allowed,true)){throw new \InvalidArgumentException('Rôle invalide.');}}$roles=array_values(array_unique([...$roles,'ROLE_USER']));
            
            if(array_intersect($roles,['ROLE_ADMIN','ROLE_SUPER_ADMIN']) && !$this->isGranted('ROLE_SUPER_ADMIN')){throw $this->createAccessDeniedException();}
            if(!$first || !$last || mb_strlen($first.' '.$last)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>180 || mb_strlen($mobile)>30 || !Uuid::isValid($oid)){throw new \InvalidArgumentException('Renseignez nom, prénoms, email et organisation.');}
            $org=$db->fetchAssociative('SELECT * FROM snvlt_organization WHERE id=:id AND active=true',['id'=>$oid]);if(!$org){throw new \InvalidArgumentException('Organisation invalide.');}
            if(in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true) && !in_array('ROLE_SUPER_ADMIN',$roles,true)){
                $count=(int)$db->fetchOne("SELECT COUNT(*) FROM app_user WHERE active=true AND jsonb_exists(roles::jsonb,'ROLE_SUPER_ADMIN')");if($count<=1){throw new \InvalidArgumentException('Conservez au moins un Super Admin actif.');}}
            if(in_array('ROLE_SUPER_ADMIN',$roles,true) && (int)$db->fetchOne("SELECT COUNT(*) FROM app_user WHERE id<>:id AND jsonb_exists(roles::jsonb,'ROLE_SUPER_ADMIN')",['id'=>$u->getId()])>=2){throw new \InvalidArgumentException('Deux Super Admins maximum.');}
            if($db->fetchOne('SELECT id FROM app_user WHERE email=:e AND id<>:id',['e'=>$email,'id'=>$u->getId()])){throw new \InvalidArgumentException('Email déjà utilisé.');}
            $group=null;if($groupId!==''){if(!Uuid::isValid($groupId)){throw new \InvalidArgumentException('Groupe invalide.');}$group=$em->find(\App\Entity\SystemGroup::class,$groupId);if(!$group || !$group->isSystem()){throw new \InvalidArgumentException('Groupe système requis.');}}
            if(!array_intersect($roles,['ROLE_ADMIN','ROLE_SUPER_ADMIN']) && !$group){throw new \InvalidArgumentException('Attribuez un groupe système.');}
            $pw=$r->request->getString('password');if(!$id || $pw!==''){$policy->validate($pw);if(!hash_equals($pw,$r->request->getString('confirm'))){throw new \InvalidArgumentException('Confirmation du mot de passe différente.');}$u->setPassword($hasher->hashPassword($u,$pw));}
            $u->setEmail($email)->setNames($first,$last)->setMobile($mobile)->setOrganizationId($oid)->setStructureName($org['name'])->setOperatorKey($org['operator_key'])->setGroup($group)->setRoles($roles);
            $em->persist($u);$em->flush();if($id){$db->executeStatement('UPDATE snvlt_session SET revoked=true WHERE user_id=:u AND session_key<>:k',['u'=>$u->getId(),'k'=>hash('sha256',$r->getSession()->getId())]);}
            $db->executeStatement('UPDATE snvlt_organization SET manager_id=NULL WHERE manager_id=:u',['u'=>$u->getId()]);
            if(in_array('ROLE_STRUCTURE_MANAGER',$roles,true)){$db->update('snvlt_organization',['manager_id'=>$u->getId()],['id'=>$oid]);}
            $db->commit();$this->addFlash('success','Utilisateur enregistré.');
        }catch(\InvalidArgumentException $e){if($db->isTransactionActive()){$db->rollBack();}$this->addFlash('error',$e->getMessage());}
        catch(\Throwable $e){if($db->isTransactionActive()){$db->rollBack();}throw $e;}
        return $this->redirectToRoute('admin_users');
    }
    #[Route('/admin/utilisateurs/imprimer',name: 'admin_users_print',methods: ['GET'])]
    public function printUsers(Connection $db): Response
    { return $this->render('admin/print_users.html.twig',['users'=>$db->fetchAllAssociative('SELECT u.display_name,u.email,u.operator_key,u.structure_name,g.name AS group_name FROM app_user u LEFT JOIN system_group g ON g.id=u.group_id ORDER BY u.display_name')]); }
}
