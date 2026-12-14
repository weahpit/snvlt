<?php
namespace App\Service;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;
final class PrivateStorage {
 public function __construct(#[Autowire('%kernel.project_dir%')] private string $root) {}
 public function save(UploadedFile $f,string $kind): array {
  $max=$kind==='apk'?100*1024*1024:10*1024*1024;
  if(!$f->isValid() || !$f->getSize() || $f->getSize()>$max){throw new \InvalidArgumentException('Fichier invalide ou trop volumineux.');}
  $mime=(string)$f->getMimeType();$ext=null;
  if($kind==='apk'){
   if(strtolower($f->getClientOriginalExtension())!=='apk'){throw new \InvalidArgumentException('Fichier APK requis.');}
   $z=new \ZipArchive();if($z->open($f->getPathname())!==true){throw new \InvalidArgumentException('APK invalide.');}
   $valid=$z->locateName('AndroidManifest.xml')!==false && ($z->locateName('classes.dex')!==false || $z->locateName('resources.arsc')!==false);$z->close();if(!$valid){throw new \InvalidArgumentException('Structure APK invalide.');}$ext='apk';$mime='application/vnd.android.package-archive';
  }else{
   $formats=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
   if($kind==='photo'){unset($formats['application/pdf']);}
   if(!isset($formats[$mime])){throw new \InvalidArgumentException('Formats autorisés : PDF, JPEG, PNG et WebP (images uniquement pour les photos).');}$ext=$formats[$mime];
   if(str_starts_with($mime,'image/')){$i=@getimagesize($f->getPathname());if(!$i || $i[0]*$i[1]>16000000){throw new \InvalidArgumentException('Image invalide ou trop grande.');}}
  }
  $name=Uuid::v7()->toRfc4122().'.'.$ext;$dir=$this->root.'/var/snvlt-files';if(!is_dir($dir) && !mkdir($dir,0750,true)){throw new \RuntimeException('Stockage indisponible.');}$f->move($dir,$name);
  return ['name'=>$name,'mime'=>$mime,'sha256'=>hash_file('sha256',$dir.'/'.$name)];
 }
 public function path(string $name): string {if(!preg_match('/^[a-f0-9-]{36}\.(apk|pdf|jpg|png|webp)$/D',$name)){throw new \InvalidArgumentException('Fichier invalide.');}$p=$this->root.'/var/snvlt-files/'.$name;if(!is_file($p)){throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();}return $p;}
 public function remove(string $name): void {try{unlink($this->path($name));}catch(\Throwable){}}
}
