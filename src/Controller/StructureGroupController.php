<?php
namespace App\Controller;
use App\Service\{AdministrationService, PermissionService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_STRUCTURE_MANAGER')]
final class StructureGroupController extends AbstractController
{
    private function csrf(Request $r,string $id): void { if (!$this->isCsrfTokenValid($id,$r->request->getString('_token'))) { throw $this->createAccessDeniedException(); } }
    private function own(string $id,PermissionService $p): void { if (!Uuid::isValid($id) || !$p->owned($this->getUser(),$id)) { throw $this->createAccessDeniedException(); } }
    #[Route('/structure/groupes',name: 'structure_groups',methods: ['GET'],defaults: ['_snvlt_menu'=>true,'_snvlt_label'=>'Mes sous-groupes'])]
    public function groups(Connection $db,PermissionService $p): Response
    {
        $u=$this->getUser();$current=$p->groupOf($u);$parents=$db->fetchAllAssociative('SELECT id,name FROM system_group WHERE id=:g OR owner_id=:u ORDER BY name',['g'=>$current,'u'=>$u->getId()]);
        return $this->render('structure/groups.html.twig',['groups'=>$db->fetchAllAssociative('SELECT g.*,p.name AS parent_name FROM system_group g JOIN system_group p ON p.id=g.parent_id WHERE g.owner_id=:u ORDER BY g.name',['u'=>$u->getId()]),'parents'=>$parents,'write'=>$p->canRoute($u,'structure_groups','ecriture'),'delete'=>$p->canRoute($u,'structure_groups','suppression'),'print'=>$p->canRoute($u,'structure_groups','impression')]);
    }
    #[Route('/structure/groupes/creer',name: 'structure_group_create',methods: ['POST'],defaults: ['_snvlt_menu'=>true,'_snvlt_base_route'=>'structure_groups','_snvlt_action'=>'ecriture'])]
    public function create(Request $r,AdministrationService $service): Response
    { $this->csrf($r,'subgroup');try { $service->createGroup($this->getUser(),$r->request->getString('name'),$r->request->getString('parent_id'));$this->addFlash('success','Sous-groupe créé. Les droits sont hérités et plafonnés par vos permissions actuelles.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('structure_groups'); }
    #[Route('/structure/groupes/{id}/renommer',name: 'structure_group_rename',methods: ['POST'],defaults: ['_snvlt_menu'=>true,'_snvlt_base_route'=>'structure_groups','_snvlt_action'=>'ecriture'])]
    public function rename(string $id,Request $r,AdministrationService $service,PermissionService $p): Response
    { $this->own($id,$p);$this->csrf($r,'rename_group_'.$id);try { $service->renameGroup($this->getUser(),$id,$r->request->getString('name'));$this->addFlash('success','Sous-groupe renommé.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('structure_groups'); }
    #[Route('/structure/groupes/{id}/supprimer',name: 'structure_group_delete',methods: ['POST'],defaults: ['_snvlt_menu'=>true,'_snvlt_base_route'=>'structure_groups','_snvlt_action'=>'suppression'])]
    public function delete(string $id,Request $r,AdministrationService $service,PermissionService $p): Response
    { $this->own($id,$p);$this->csrf($r,'delete_group_'.$id);try { $service->deleteGroup($this->getUser(),$id);$this->addFlash('success','Sous-groupe supprimé.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('structure_groups'); }
    #[Route('/structure/groupes/{id}/permissions',name: 'structure_permissions',methods: ['GET'],defaults: ['_snvlt_menu'=>true,'_snvlt_base_route'=>'structure_groups','_snvlt_action'=>'lecture'])]
    public function permissions(string $id,Connection $db,PermissionService $p): Response
    {
        $this->own($id,$p);$u=$this->getUser();$g=$db->fetchAssociative('SELECT * FROM system_group WHERE id=:id',['id'=>$id]);$menus=$db->fetchAllAssociative('SELECT * FROM app_menu ORDER BY position,name');$current=$p->groupOf($u);
        foreach ($menus as &$m) { $m['effective']=$p->effective($id,$m['id']);$m['ceiling']=$current ? $p->effective($g['parent_id'],$m['id']) & $p->effective($current,$m['id']) : 0; }
        return $this->render('admin/permissions.html.twig',['group'=>$g,'menus'=>$menus,'actions'=>PermissionService::ACTIONS,'target'=>'structure_permissions_save','back'=>'structure_groups','system'=>false,'readonly'=>!$p->canRoute($u,'structure_groups','ecriture')]);
    }
    #[Route('/structure/groupes/{id}/permissions',name: 'structure_permissions_save',methods: ['POST'],defaults: ['_snvlt_menu'=>true,'_snvlt_base_route'=>'structure_groups','_snvlt_action'=>'ecriture'])]
    public function savePermissions(string $id,Request $r,AdministrationService $service,PermissionService $p): Response
    { $this->own($id,$p);$this->csrf($r,'permissions_'.$id);try { $service->savePermissions($this->getUser(),$id,$r->request->all('permissions'),$r->request->getString('reset')==='1');$this->addFlash('success','Permissions du sous-groupe enregistrées.'); } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }return $this->redirectToRoute('structure_permissions',['id'=>$id]); }
    #[Route('/structure/groupes/imprimer',name: 'structure_groups_print',methods: ['GET'],defaults: ['_snvlt_menu'=>true,'_snvlt_base_route'=>'structure_groups','_snvlt_action'=>'impression'])]
    public function print(Connection $db): Response
    { return $this->render('structure/print_groups.html.twig',['groups'=>$db->fetchAllAssociative('SELECT g.name,p.name AS parent_name FROM system_group g JOIN system_group p ON p.id=g.parent_id WHERE g.owner_id=:u ORDER BY g.name',['u'=>$this->getUser()->getId()])]); }
}
