<?php
namespace App\Tests\Service;
use App\Service\NavigationState;
use Symfony\Component\HttpFoundation\{Request,RequestStack};
use PHPUnit\Framework\TestCase;
final class NavigationStateTest extends TestCase {
 private function service(string $route): NavigationState {$r=new Request();$r->attributes->set('_route',$route);$s=new RequestStack();$s->push($r);return new NavigationState($s);}
 public function testReferenceChildHighlightsReferences(): void {$s=$this->service('app_reference_list');self::assertTrue($s->active('app_references'));self::assertFalse($s->active('app_dashboard'));}
 public function testCsvImportHighlightsReferences(): void {self::assertTrue($this->service('app_reference_csv_import')->active('app_references'));}
 public function testAdminPermissionHighlightsGroups(): void {$s=$this->service('admin_permissions_save');self::assertTrue($s->active('admin_groups'));self::assertTrue($s->administration());}
 public function testDashboardOnlyOnDashboard(): void {self::assertTrue($this->service('app_dashboard')->active('app_dashboard'));self::assertFalse($this->service('app_operations')->active('app_dashboard'));}
 public function testOperationDecisions(): void {self::assertTrue($this->service('app_operation_decide')->active('app_operations'));}
 public function testMembershipReview(): void {self::assertTrue($this->service('structure_registration_review')->active('structure_registrations'));}
}
