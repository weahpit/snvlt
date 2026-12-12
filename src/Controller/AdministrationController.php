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
#[IsGranted('ROLE_SUPER_ADMIN')]
final class AdministrationController extends AbstractController
{
    private function csrf(Request $r,string $key): void { if (!$this->isCsrfTokenValid($key,$r->request->getString('_token'))) { throw $this->createAccessDeniedException(); } }
    private function id(string $id): void { if (!Uuid::isValid($id)) { throw $this->createNotFoundException(); } }
    #[Route('/admin/menus',name: 'admin_menus',methods: ['GET'])]
    public function menus(Request $r,Connection $db,MenuService $menus): Response
    {
        $edit=null;$id=$r->query->getString('edit');if ($id) { $this->id($id);$edit=$db->fetchAssociative('SELECT * FROM app_menu WHERE id=:id',['id'=>$id]);if (!$edit) { throw $this->createNotFoundException(); } }
        return $this->render('admin/menus.html.twig',['menus'=>$db->fetchAllAssociative('SELECT m.*, p.name AS parent_name FROM app_menu m LEFT JOIN app_menu p ON p.id=m.parent_id ORDER BY m.position,m.name'),'routes'=>$menus->availableRoutes(),'icons'=>MenuService::ICONS,'edit'=>$edit]);
    }
    #[Route('/admin/menus/enregistrer',name: 'admin_menu_save',methods: ['POST'])]
    public function saveMenu(Request $r,AdministrationService $service): Response
    {
        $this->csrf($r,'menu');try { $service->saveMenu($this->getUser(),['name'=>$r->request->getString('name'),'icon'=>$r->request->getString('icon'),'parent_id'=>$r->request->getString('parent_id'),'classname'=>$r->request->getString('classname'),'position'=>$r->request->getString('position')],$r->request->getString('id')?:null);$this->addFlash('success','Menu enregistré.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('admin_menus');
    }
    #[Route('/admin/menus/{id}/supprimer',name: 'admin_menu_delete',methods: ['POST'])]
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
        $edit=null;$id=$r->query->getString('edit');if ($id) { $this->id($id);$edit=$em->find(User::class,$id);if (!$edit || in_array('ROLE_SUPER_ADMIN',$edit->getRoles(),true)) { throw $this->createNotFoundException(); } }
        return $this->render('admin/users.html.twig',['users'=>$db->fetchAllAssociative('SELECT u.id,u.display_name,u.email,u.operator_key,u.structure_name,g.name AS group_name,u.roles FROM app_user u LEFT JOIN system_group g ON g.id=u.group_id ORDER BY u.display_name'),'groups'=>$db->fetchAllAssociative('SELECT id,name FROM system_group WHERE system=true ORDER BY name'),'operators'=>User::OPERATORS,'edit'=>$edit]);
    }
    #[Route('/admin/utilisateurs/enregistrer',name: 'admin_user_save',methods: ['POST'])]
    public function saveUser(Request $r,EntityManagerInterface $em,Connection $db,PasswordPolicy $policy,UserPasswordHasherInterface $hasher): Response
    {
        $this->csrf($r,'user');
        try {
            $db->beginTransaction();$db->executeQuery('SELECT pg_advisory_xact_lock(9374202)')->fetchOne();
            $id=$r->request->getString('id');$u=new User();if ($id) { $this->id($id);$u=$em->find(User::class,$id);if (!$u || in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true)) { throw $this->createAccessDeniedException(); } }
            $email=mb_strtolower(trim($r->request->getString('email')));$name=trim($r->request->getString('display_name'));$structure=trim($r->request->getString('structure_name'));$operator=$r->request->getString('operator_key');$groupId=$r->request->getString('group_id');
            if (!filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>180 || $name==='' || mb_strlen($name)>100 || $structure==='' || mb_strlen($structure)>180 || !in_array($operator,User::OPERATORS,true) || !Uuid::isValid($groupId)) { throw new \InvalidArgumentException('Renseignez un nom, un email valide, la structure, un opérateur et un groupe système.'); }
            $g=$em->find(\App\Entity\SystemGroup::class,$groupId);if (!$g || !$g->isSystem()) { throw new \InvalidArgumentException('Groupe système requis pour un responsable principal.'); }
            if ($db->fetchOne('SELECT id FROM app_user WHERE email=:email AND id<>:id',['email'=>$email,'id'=>$u->getId()])) { throw new \InvalidArgumentException('Cet email est déjà utilisé.'); }
            $pw=$r->request->getString('password');if (!$id || $pw!=='') { $policy->validate($pw);$u->setPassword($hasher->hashPassword($u,$pw)); }
            $u->setEmail($email)->setDisplayName($name)->setStructureName($structure)->setOperatorKey($operator)->setGroup($g)->setRoles(['ROLE_STRUCTURE_MANAGER']);
            $em->persist($u);$em->flush();$db->commit();$this->addFlash('success','Responsable enregistré. Communiquez ses accès par un canal sûr.');
        } catch (\InvalidArgumentException $e) { if ($db->isTransactionActive()) { $db->rollBack(); }$this->addFlash('error',$e->getMessage()); }
        catch (\Throwable $e) { if ($db->isTransactionActive()) { $db->rollBack(); }throw $e; }
        return $this->redirectToRoute('admin_users');
    }
    #[Route('/admin/utilisateurs/imprimer',name: 'admin_users_print',methods: ['GET'])]
    public function printUsers(Connection $db): Response
    { return $this->render('admin/print_users.html.twig',['users'=>$db->fetchAllAssociative('SELECT u.display_name,u.email,u.operator_key,u.structure_name,g.name AS group_name FROM app_user u LEFT JOIN system_group g ON g.id=u.group_id ORDER BY u.display_name')]); }
}
