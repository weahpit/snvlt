<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\Routing\RouterInterface;
final class MenuService
{
    public const ICONS=['leaf'=>'♧','tree'=>'♠','users'=>'♙','truck'=>'⇢','shield'=>'◈','report'=>'▤','settings'=>'⚙','folder'=>'▣','globe'=>'◎'];
    public function __construct(private Connection $db,private PermissionService $permissions,private RouterInterface $router,private NavigationState $state) {}
    public function availableRoutes(): array
    {
        $out=[];
        foreach ($this->router->getRouteCollection() as $name=>$route) {
            if (($route->getDefault('_snvlt_menu') || $route->getDefault('_snvlt_catalog')) && !$route->getDefault('_snvlt_action')) { $out[$name]=$route->getDefault('_snvlt_label') ?? $name; }
        }
        return $out;
    }
    public function tree(User $u): array
    {
        $rows=$this->db->fetchAllAssociative("SELECT m.*,s.value AS icon_image FROM app_menu m LEFT JOIN application_setting s ON s.setting_key='menu_icon_' || m.id::text ORDER BY m.position,m.name");
        $build=function (?string $parent,array $seen=[]) use (&$build,$rows,$u): array {
            $out=[];
            foreach ($rows as $r) {
                if (in_array($r['classname'],['app_operations','app_publications','structure_registrations'],true)) {continue;}
                if ($r['parent_id']!==$parent || isset($seen[$r['id']]) || count($seen)>=4) { continue; }
                $branch=$seen; $branch[$r['id']]=true;$r['children']=$build($r['id'],$branch);
                $r['visible_route']=$r['classname'] && isset($this->availableRoutes()[$r['classname']]) && $this->permissions->can($u,$r['id'],'lecture') ? $r['classname'] : null;
                $r['active']=($r['classname'] && $this->state->active($r['classname'])) || (bool)array_filter($r['children'],fn(array $child)=>$child['active']);$r['symbol']=self::ICONS[$r['icon']]??'♧';
                if ($r['visible_route'] || $r['children']) { $out[]=$r; }
            }
            return $out;
        };
        return $build(null);
    }
}
