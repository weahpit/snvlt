<?php
namespace App\Service;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;
final class ApplicationOptions
{
    public function __construct(private Connection $db,#[Autowire('%kernel.project_dir%')] private string $root) {}
    public function image(): ?array
    {
        try {
            if (!$this->db->fetchOne("SELECT to_regclass('application_setting')")) { return null; }
            $json=$this->db->fetchOne("SELECT value FROM application_setting WHERE setting_key='login_image'");
            $image=$json ? json_decode($json,true) : null;
            if (!is_array($image) || !isset($image['filename'],$image['mime'],$image['version']) || !preg_match('/^[a-f0-9-]{36}\.(jpg|png|webp)$/D',$image['filename']) || !in_array($image['mime'],['image/jpeg','image/png','image/webp'],true) || !is_file($this->root.'/var/login-images/'.$image['filename'])) { return null; }
            return $image;
        } catch (\Doctrine\DBAL\Exception) { return null; }
    }
    public function path(array $image): string { return $this->root.'/var/login-images/'.$image['filename']; }
    public function save(UploadedFile $file): void
    {
        if (!$file->isValid() || $file->getSize()>5*1024*1024) { throw new \InvalidArgumentException('Image valide de 5 Mo maximum requise.'); }
        $info=@getimagesize($file->getPathname());
        $formats=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!$info || !isset($formats[$info['mime']]) || $info[0]<300 || $info[1]<300 || $info[0]>6000 || $info[1]>6000 || $info[0]*$info[1]>16000000) { throw new \InvalidArgumentException('Image JPEG, PNG ou WebP, de 300 à 6000 pixels par côté, 16 mégapixels maximum. SVG et fichiers exécutables refusés.'); }
        $id=Uuid::v7()->toRfc4122();$filename=$id.'.'.$formats[$info['mime']];$dir=$this->root.'/var/login-images';
        if (!is_dir($dir) && !mkdir($dir,0750,true) && !is_dir($dir)) { throw new \RuntimeException('Stockage des images indisponible.'); }
        $file->move($dir,$filename);
        $image=['filename'=>$filename,'mime'=>$info['mime'],'version'=>$id];$old=null;
        try {
            $this->db->transactional(function () use ($image,&$old): void {
                $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374203)')->fetchOne();$old=$this->image();
                $this->db->executeStatement("INSERT INTO application_setting(id,setting_key,value) VALUES(:id,'login_image',:value) ON CONFLICT(setting_key) DO UPDATE SET value=EXCLUDED.value",['id'=>Uuid::v7()->toRfc4122(),'value'=>json_encode($image,JSON_THROW_ON_ERROR)]);
            });
        } catch (\Throwable $e) { @unlink($dir.'/'.$filename);throw $e; }
        if ($old) { @unlink($this->path($old)); }
    }
    public function reset(): void
    {
        $old=null;$this->db->transactional(function () use (&$old): void { $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374203)')->fetchOne();$old=$this->image();$this->db->executeStatement("DELETE FROM application_setting WHERE setting_key='login_image'"); });
        if ($old) { @unlink($this->path($old)); }
    }
}
