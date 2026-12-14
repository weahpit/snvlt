<?php
namespace App\Tests\Service;
use App\Service\{AppearanceSettings,SystemSettings};
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
final class AppearanceSettingsTest extends TestCase {
 private function service(): AppearanceSettings {$db=$this->createMock(Connection::class);return new AppearanceSettings(new SystemSettings($db),$db);}
 public function testDefaultsAreValid(): void {self::assertSame(AppearanceSettings::DEFAULTS,$this->service()->validate(AppearanceSettings::DEFAULTS));}
 public function testContrast(): void {self::assertSame(21.0,AppearanceSettings::contrast('#ffffff','#000000'));}
 public function testVividBackgroundWithWhiteTextAllowed(): void {$v=$this->service()->validate(array_replace(AppearanceSettings::DEFAULTS,['menu_bg'=>'#ff9900','menu_color'=>'#ffffff']));self::assertSame('#ff9900',$v['menu_bg']);}
 public function testForeignFontRejected(): void {$this->expectException(\InvalidArgumentException::class);$this->service()->validate(array_replace(AppearanceSettings::DEFAULTS,['menu_font'=>'Unknown']));}
 public function testSafeCss(): void {self::assertSame('.panel{border-radius:12px;}',$this->service()->safeCss('.panel { border-radius: 12px; }'));}
 public function testRemoteCssRejected(): void {$this->expectException(\InvalidArgumentException::class);$this->service()->safeCss('@import "https://example.test/a.css";');}
 public function testSelectorRejected(): void {$this->expectException(\InvalidArgumentException::class);$this->service()->safeCss('input[value] {color:#000000;}');}
 public function testUrlRejected(): void {$this->expectException(\InvalidArgumentException::class);$this->service()->safeCss('.panel{background-image:url(https://example.test/x);}');}
}