<?php
namespace App\Tests\Service;
use App\Service\TableTools;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
final class TableToolsTest extends TestCase {
 private function rows(): array {return [['index'=>0,'values'=>['ALPHA','10']],['index'=>1,'values'=>['BETA','2']],['index'=>2,'values'=>['GAMMA','30']]];}
 public function testSearch(): void {$r=Request::create('/test','GET',['t1_q'=>'beta']);$s=(new TableTools())->select($this->rows(),$r,'t1_',2);self::assertSame(1,$s['total']);self::assertSame('BETA',$s['selected'][0]['values'][0]);}
 public function testNumericSort(): void {$r=Request::create('/test','GET',['t1_sort'=>1]);$s=(new TableTools())->select($this->rows(),$r,'t1_',2);self::assertSame('2',$s['selected'][0]['values'][1]);}
 public function testColumnFilter(): void {$r=Request::create('/test','GET',['t1_column'=>0,'t1_filter'=>'gamma']);self::assertSame(1,(new TableTools())->select($this->rows(),$r,'t1_',2)['total']);}
 public function testPageClamped(): void {$r=Request::create('/test','GET',['t1_page'=>999]);self::assertSame(1,(new TableTools())->select($this->rows(),$r,'t1_',2)['page']);}
 public function testCsvFormulaEscaped(): void {self::assertSame("'=1+1",TableTools::safeCsv('=1+1'));self::assertSame('ALPHA',TableTools::safeCsv('ALPHA'));}
 public function testEnhanceAndCsv(): void {$html='<html><head><meta charset="UTF-8"></head><body><table><thead><tr><th>Nom</th><th>Action</th></tr></thead><tbody><tr><td>FORÊT</td><td><a href="/edit">Modifier</a></td></tr></tbody></table></body></html>';$t=new TableTools();$response=$t->enhance($html,Request::create('/test'),true);self::assertStringContainsString('table-tools',$response->getContent());self::assertStringContainsString('Modifier',$response->getContent());$csv=$t->enhance($html,Request::create('/test','GET',['table_export'=>'csv','table_target'=>1]),true)->getContent();self::assertStringContainsString('FORÊT',$csv);self::assertStringNotContainsString('Modifier',$csv);}
 public function testExportPermission(): void {$this->expectException(\Symfony\Component\Security\Core\Exception\AccessDeniedException::class);(new TableTools())->enhance('<html><body><table><thead><tr><th>Nom</th></tr></thead><tbody></tbody></table></body></html>',Request::create('/test','GET',['table_export'=>'csv']),false);}
}