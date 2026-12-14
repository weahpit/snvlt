<?php
namespace App\Service;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
/** Aucun DDL ni création d’utilisateur lors d’une requête HTTP. */
final class DatabaseReadiness
{
    public function __construct(private Connection $db, private LoggerInterface $logger) {}
    public function status(): string
    {
        try {
            foreach (['app_user'=>['id'],'auth_email_code'=>['id','user_id'],'auth_guard'=>['id'],'app_menu'=>['id'],'system_group'=>['id'],'group_permission'=>['id','group_id','menu_id'],'application_setting'=>['id'],'snvlt_organization'=>['id'],'snvlt_exercise'=>['id'],'snvlt_operation'=>['id'],'snvlt_session'=>['id']] as $table=>$columns) {
                if (!$this->db->fetchOne('SELECT to_regclass(:table)', ['table'=>$table])) { return 'missing'; }
                foreach ($columns as $column) {
                    $type=$this->db->fetchOne("SELECT format_type(a.atttypid, a.atttypmod) FROM pg_attribute a WHERE a.attrelid=to_regclass(:table) AND a.attname=:column AND NOT a.attisdropped", ['table'=>$table,'column'=>$column]);
                    if ($type!=='uuid') { return 'outdated'; }
                }
            }
            foreach (['group_id','operator_key','structure_name','must_change_password'] as $column) {
                if (!$this->db->fetchOne("SELECT 1 FROM pg_attribute WHERE attrelid=to_regclass('app_user') AND attname=:column AND NOT attisdropped",['column'=>$column])) { return 'outdated'; }
            }
            return 'ready';
        } catch (\Doctrine\DBAL\Exception $e) {
            $this->logger->error('Vérification du schéma SNVLT indisponible.', ['exception_class'=>$e::class]);
            return 'unavailable';
        }
    }
}
