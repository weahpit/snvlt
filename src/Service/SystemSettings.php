<?php
namespace App\Service;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;
final class SystemSettings {
 public function __construct(private Connection $db) {}
 public function get(string $key,string $default=''): string { $v=$this->db->fetchOne('SELECT value FROM application_setting WHERE setting_key=:k',['k'=>$key]);return $v===false?$default:(string)$v; }
 public function set(string $key,string $value): void { $this->db->executeStatement('INSERT INTO application_setting(id,setting_key,value) VALUES(:id,:k,:v) ON CONFLICT(setting_key) DO UPDATE SET value=EXCLUDED.value',['id'=>Uuid::v7()->toRfc4122(),'k'=>$key,'v'=>$value]); }
}
