<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class AdministrationService
{
    public function __construct(private Connection $db,private PermissionService $permissions,private MenuService $menus) {}
    private function super(User $u): void { if (!$this->permissions->isSuper($u)) { throw new AccessDeniedException(); } }
    private function structureAction(User $u,string $action): void
    {
        if (!$this->permissions->isSuper($u) && !in_array('ROLE_ADMIN',$u->getRoles(),true) && (!in_array('ROLE_STRUCTURE_MANAGER',$u->getRoles(),true) || !$this->permissions->canRoute($u,'structure_groups',$action))) { throw new AccessDeniedException('Action non autorisée pour votre structure.'); }
    }
    private function lock(): void { $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374202)')->fetchOne(); }
    private function uuid(string $v): void { if (!Uuid::isValid($v)) { throw new \InvalidArgumentException('Identifiant UUID invalide.'); } }
    private function name(string $v,int $max=120): string { $v=trim($v);if ($v==='' || mb_strlen($v)>$max) { throw new \InvalidArgumentException('Nom requis, longueur maximale '.$max.'.'); } return $v; }
    public function saveMenu(User $actor,array $data,?string $id): string
    {
        $this->super($actor);
        return $this->db->transactional(function () use ($data,$id): string {
            $this->lock(); if ($id) { $this->uuid($id); if (!$this->db->fetchOne('SELECT id FROM app_menu WHERE id=:id',['id'=>$id])) { throw new \InvalidArgumentException('Menu introuvable.'); } }
            $name=$this->name($data['name']);$icon=$data['icon'];$parent=$data['parent_id']?:null;$route=$data['classname']?:null;
            if (!isset(MenuService::ICONS[$icon])) { throw new \InvalidArgumentException('Icône inconnue.'); }
            if ($route && !isset($this->menus->availableRoutes()[$route])) { throw new \InvalidArgumentException('Route non autorisée ou non enregistrée.'); }
            if ($route && $this->db->fetchOne('SELECT id FROM app_menu WHERE classname=:r AND id<>:id',['r'=>$route,'id'=>$id??Uuid::v7()->toRfc4122()])) { throw new \InvalidArgumentException('Cette route est déjà attribuée à un menu.'); }
            $ancestors=[];$cursor=$parent;
            while ($cursor) {
                $this->uuid($cursor); if ($cursor===$id || isset($ancestors[$cursor]) || count($ancestors)>=3) { throw new \InvalidArgumentException('Hiérarchie de menu cyclique ou trop profonde (4 niveaux maximum).'); }
                $ancestors[$cursor]=true;$row=$this->db->fetchAssociative('SELECT parent_id FROM app_menu WHERE id=:id',['id'=>$cursor]);if (!$row) { throw new \InvalidArgumentException('Parent introuvable.'); }$cursor=$row['parent_id'];
            }
            // Reparenting must also respect the depth of existing descendants.
            $desc=function (string $node,array $seen=[]) use (&$desc): int {
                if (isset($seen[$node])) { throw new \InvalidArgumentException('Cycle de menus.'); }$seen[$node]=true;$depth=1;
                foreach ($this->db->fetchFirstColumn('SELECT id FROM app_menu WHERE parent_id=:id',['id'=>$node]) as $child) { $depth=max($depth,1+$desc($child,$seen)); }return $depth;
            };
            if ($id && count($ancestors)+$desc($id)>4) { throw new \InvalidArgumentException('Les descendants dépasseraient 4 niveaux.'); }
            $row=['name'=>$name,'icon'=>$icon,'parent_id'=>$parent,'classname'=>$route,'position'=>max(0,min(9999,(int)$data['position']))];
            if ($id) { $this->db->update('app_menu',$row,['id'=>$id]); } else { $row['id']=Uuid::v7()->toRfc4122();$this->db->insert('app_menu',$row); }return $id??$row['id'];
        });
    }
    public function deleteMenu(User $actor,string $id): void
    {
        $this->super($actor);$this->uuid($id);
        $this->db->transactional(function () use ($id): void { $this->lock();if ($this->db->fetchOne('SELECT id FROM app_menu WHERE parent_id=:id',['id'=>$id])) { throw new \InvalidArgumentException('Supprimez ou déplacez les sous-menus avant ce menu.'); }$this->db->delete('app_menu',['id'=>$id]); });
    }
    public function createGroup(User $actor,string $name,?string $parent): string
    {
        return $this->db->transactional(function () use ($actor,$name,$parent): string {
            $this->lock();$this->structureAction($actor,'ecriture');$name=$this->name($name);$isSuper=$this->permissions->isSuper($actor) || in_array('ROLE_ADMIN',$actor->getRoles(),true);
            if ($isSuper && !$parent) { $owner=null;$system=true; }
            else {
                if (!in_array('ROLE_STRUCTURE_MANAGER',$actor->getRoles(),true)) { throw new AccessDeniedException(); }
                if (!$parent) { throw new \InvalidArgumentException('Groupe parent requis.'); }$this->uuid($parent);
                $current=$this->permissions->groupOf($actor);
                if ($parent!==$current && !$this->permissions->owned($actor,$parent)) { throw new AccessDeniedException('Parent hors de votre structure.'); }
                $seen=[];$cursor=$parent;
                while ($cursor) { if (isset($seen[$cursor]) || count($seen)>=8) { throw new \InvalidArgumentException('Profondeur des groupes limitée à 8 niveaux.'); }$seen[$cursor]=true;$row=$this->db->fetchAssociative('SELECT parent_id FROM system_group WHERE id=:id',['id'=>$cursor]);if (!$row) { throw new \InvalidArgumentException('Parent inexistant.'); }$cursor=$row['parent_id']; }
                $owner=$actor->getId();$system=false;
            }
            $duplicate=$this->db->fetchOne('SELECT id FROM system_group WHERE name=:n AND owner_id IS NOT DISTINCT FROM CAST(:u AS uuid)',['n'=>$name,'u'=>$owner]);
            if ($duplicate) { throw new \InvalidArgumentException('Un groupe de ce nom existe déjà dans ce périmètre.'); }
            $id=Uuid::v7()->toRfc4122();$this->db->insert('system_group',['id'=>$id,'name'=>$name,'system'=>$system?'true':'false','parent_id'=>$parent,'owner_id'=>$owner]);return $id;
        });
    }
    public function savePermissions(User $actor,string $groupId,array $submitted,bool $reset=false): void
    {
        $this->uuid($groupId);
        $this->db->transactional(function () use ($actor,$groupId,$submitted,$reset): void {
            $this->lock();$this->structureAction($actor,'ecriture');$g=$this->db->fetchAssociative('SELECT * FROM system_group WHERE id=:id',['id'=>$groupId]);if (!$g) { throw new \InvalidArgumentException('Groupe inexistant.'); }
            $super=$this->permissions->isSuper($actor) || in_array('ROLE_ADMIN',$actor->getRoles(),true);
            if (!$super && (!in_array('ROLE_STRUCTURE_MANAGER',$actor->getRoles(),true) || !$this->permissions->owned($actor,$groupId))) { throw new AccessDeniedException(); }
            if ($reset) { if (filter_var($g['system'],FILTER_VALIDATE_BOOL)) { throw new \InvalidArgumentException('Un groupe système ne possède pas de parent à hériter.'); }$this->db->delete('group_permission',['group_id'=>$groupId]);return; }
            $menus=$this->db->fetchAllAssociative('SELECT id FROM app_menu');$valid=array_column($menus,'id');
            foreach (array_keys($submitted) as $menuId) { if (!in_array($menuId,$valid,true)) { throw new \InvalidArgumentException('Menu inconnu.'); } }
            $rows=[];
            foreach ($menus as $m) {
                $mask=0; $flags=$submitted[$m['id']]??[];
                if (!is_array($flags)) { throw new \InvalidArgumentException('Permissions mal formées.'); }
                foreach ($flags as $action=>$v) { if (!isset(PermissionService::ACTIONS[$action]) || $v!=='1') { throw new \InvalidArgumentException('Permission invalide.'); } $mask|=PermissionService::ACTIONS[$action]; }
                if ($mask>0 && ($mask&1)===0) { throw new \InvalidArgumentException('La lecture est nécessaire pour les autres droits.'); }
                if (!filter_var($g['system'],FILTER_VALIDATE_BOOL)) {
                    $ownerGroup=$this->db->fetchOne('SELECT group_id FROM app_user WHERE id=:u',['u'=>$g['owner_id']]);
                    $ceiling=$ownerGroup ? ($this->permissions->effective($g['parent_id'],$m['id']) & $this->permissions->effective((string)$ownerGroup,$m['id'])) : 0;
                    if (($mask & ~$ceiling)!==0) { throw new AccessDeniedException('Vous ne pouvez pas déléguer un droit supérieur au parent ou au responsable.'); }
                }
                $rows[]=['id'=>Uuid::v7()->toRfc4122(),'group_id'=>$groupId,'menu_id'=>$m['id'],'mask'=>$mask];
            }
            $this->db->delete('group_permission',['group_id'=>$groupId]);foreach ($rows as $row) { $this->db->insert('group_permission',$row); }
        });
    }
    public function renameGroup(User $actor,string $id,string $name): void
    {
        $this->uuid($id);$this->db->transactional(function () use ($actor,$id,$name): void {
            $this->lock();$this->structureAction($actor,'ecriture');if (!$this->permissions->isSuper($actor) && !in_array('ROLE_ADMIN',$actor->getRoles(),true) && !$this->permissions->owned($actor,$id)) { throw new AccessDeniedException(); }
            $g=$this->db->fetchAssociative('SELECT owner_id FROM system_group WHERE id=:id',['id'=>$id]);if (!$g) { throw new \InvalidArgumentException('Groupe introuvable.'); }
            $name=$this->name($name);if ($this->db->fetchOne('SELECT id FROM system_group WHERE name=:n AND owner_id IS NOT DISTINCT FROM CAST(:u AS uuid) AND id<>:id',['n'=>$name,'u'=>$g['owner_id'],'id'=>$id])) { throw new \InvalidArgumentException('Nom de groupe déjà utilisé.'); }$this->db->update('system_group',['name'=>$name],['id'=>$id]);
        });
    }
    public function deleteGroup(User $actor,string $id): void
    {
        $this->uuid($id);$this->db->transactional(function () use ($actor,$id): void {
            $this->lock();$this->structureAction($actor,'suppression');if (!$this->permissions->isSuper($actor) && !in_array('ROLE_ADMIN',$actor->getRoles(),true) && !$this->permissions->owned($actor,$id)) { throw new AccessDeniedException(); }
            if ($this->db->fetchOne('SELECT id FROM app_user WHERE group_id=:g',['g'=>$id]) || $this->db->fetchOne('SELECT id FROM system_group WHERE parent_id=:g',['g'=>$id])) { throw new \InvalidArgumentException('Ce groupe contient des utilisateurs ou des sous-groupes.'); }$this->db->delete('system_group',['id'=>$id]);
        });
    }
}
