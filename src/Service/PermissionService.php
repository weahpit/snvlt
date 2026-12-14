<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
final class PermissionService
{
    public const ACTIONS = ['lecture'=>1,'ecriture'=>2,'impression'=>4,'suppression'=>8];
    public function __construct(private Connection $db) {}
    public function isSuper(User $u): bool { return in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true); }
    public function effective(string $groupId, string $menuId, array $seen=[]): int
    {
        if (isset($seen[$groupId]) || count($seen)>24) { return 0; }
        $seen[$groupId]=true;
        $g=$this->db->fetchAssociative('SELECT * FROM system_group WHERE id=:id',['id'=>$groupId]);
        if (!$g) { return 0; }
        $p=$this->db->fetchOne('SELECT mask FROM group_permission WHERE group_id=:g AND menu_id=:m',['g'=>$groupId,'m'=>$menuId]);
        if (filter_var($g['system'],FILTER_VALIDATE_BOOL)) { return $p===false ? 0 : (int)$p; }
        if (!$g['parent_id'] || !$g['owner_id']) { return 0; }
        $parent=$this->effective($g['parent_id'],$menuId,$seen);
        $ownerGroup=$this->db->fetchOne('SELECT group_id FROM app_user WHERE id=:u',['u'=>$g['owner_id']]);
        if (!$ownerGroup) { return 0; }
        // The creator's CURRENT group is a live ceiling, even after reassignment.
        $owner=$this->effective((string)$ownerGroup,$menuId,$seen);
        $effective=($p===false ? 15 : (int)$p) & $parent & $owner;
        return ($effective & 1)===0 ? 0 : $effective;
    }
    public function can(User $u,string $menuId,string $action): bool
    {
        if (!isset(self::ACTIONS[$action])) { return false; }
        if ($this->isSuper($u) || (in_array('ROLE_ADMIN',$u->getRoles(),true) && $action==='lecture')) { return true; }
        $group=$this->db->fetchOne('SELECT group_id FROM app_user WHERE id=:u',['u'=>$u->getId()]);
        return $group && ($this->effective((string)$group,$menuId) & self::ACTIONS[$action])!==0;
    }
    public function canRoute(User $u,string $route,string $action): bool
    {
        if ($this->isSuper($u) || (in_array('ROLE_ADMIN',$u->getRoles(),true) && $action==='lecture')) { return true; }
        $id=$this->db->fetchOne('SELECT id FROM app_menu WHERE classname=:r',['r'=>$route]);
        return $id && $this->can($u,(string)$id,$action);
    }
    public function owned(User $u,string $groupId): bool
    {
        return (bool)$this->db->fetchOne('SELECT id FROM system_group WHERE id=:g AND owner_id=:u AND system=false',['g'=>$groupId,'u'=>$u->getId()]);
    }
    public function groupOf(User $u): ?string
    { $id=$this->db->fetchOne('SELECT group_id FROM app_user WHERE id=:u',['u'=>$u->getId()]);return $id ? (string)$id : null; }
}
