<?php
namespace App\Service;
use Symfony\Component\HttpFoundation\RequestStack;
final class NavigationState {
 public function __construct(private RequestStack $requests) {}
 public function active(string $route): bool {
  $r=$this->requests->getCurrentRequest();$current=(string)$r?->attributes->get('_route');if($route===$current || $route===$r?->attributes->get('_snvlt_base_route')){return true;}
  $prefix=match($route){'app_references'=>'app_reference','app_operations'=>'app_operation','app_reports'=>'app_report','structure_groups'=>'structure_group','admin_groups'=>'admin_group','admin_users'=>'admin_user','admin_options'=>'admin_options','admin_system'=>'admin_maintenance','admin_apk'=>'admin_apk','admin_exercises'=>'admin_exercise',default=>null};
  if($prefix && str_starts_with($current,$prefix)){return true;}
  if($route==='admin_system' && $current==='admin_appearance'){return true;}
  if($route==='admin_groups' && str_starts_with($current,'admin_permissions')){return true;}
  if($route==='structure_groups' && str_starts_with($current,'structure_permissions')){return true;}
  if($route==='structure_registrations' && $current==='structure_registration_review'){return true;}
  return false;
 }
 public function administration(): bool {$route=(string)$this->requests->getCurrentRequest()?->attributes->get('_route');return str_starts_with($route,'admin_') || $route==='app_publications';}
}
