<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\File\UploadedFile;
final class ReferenceCsvImport {
 public function __construct(private Connection $db,private ReferenceService $references,private CsvReferenceReader $reader,private ScopeService $scope,private AuditService $audit) {}
 public function headers(string $kind): array {return array_keys(array_filter($this->references->definition($kind)['fields'],fn(array $f)=>$f['type']!=='image'));}
 public function model(string $kind): string {$s=fopen('php://temp','w+');fwrite($s,"\xEF\xBB\xBF");fputcsv($s,$this->headers($kind),';','"','',"\r\n");rewind($s);$csv=stream_get_contents($s);fclose($s);return $csv;}
 private function identity(string $kind): string {$fields=$this->references->definition($kind)['fields'];foreach(['code','number','name'] as $key){if(isset($fields[$key])){return $key;}}throw new \InvalidArgumentException('Clé métier absente.');}
 private function resolve(User $u,string $target,string $value): string {
  $ids=array_column($this->scope->organizations($u),'id');if(!$ids){throw new \InvalidArgumentException('Aucune organisation autorisée.');}
  // Match business codes/numbers/names, never require internal identifiers in CSV.
  $table=$this->references->table($target);$found=$this->db->executeQuery("SELECT id FROM ".$table." WHERE organization_id IN (:ids) AND (upper(data->>'code')=upper(:v) OR upper(data->>'number')=upper(:v) OR upper(data->>'name')=upper(:v) OR upper(data->>'hammer')=upper(:v)) LIMIT 2",['ids'=>$ids,'v'=>$value],['ids'=>\Doctrine\DBAL\ArrayParameterType::STRING])->fetchFirstColumn();
  if(count($found)!==1){throw new \InvalidArgumentException(count($found)===0?'Référence liée inconnue : '.$value:'Référence liée ambiguë : '.$value.'. Utilisez un code ou numéro unique.');}return (string)$found[0];
 }
 public function import(User $u,string $kind,string $organization,UploadedFile $file,string $mode): array {
  $this->scope->assertOrganization($u,$organization);$def=$this->references->definition($kind);$key=$this->identity($kind);
  if(!in_array($mode,['create','upsert'],true)){throw new \InvalidArgumentException('Mode d’import invalide.');}
  if(!$file->isValid() || strtolower($file->getClientOriginalExtension())!=='csv' || !$file->getSize() || $file->getSize()>CsvReferenceReader::MAX_BYTES){throw new \InvalidArgumentException('Fichier CSV valide de 5 Mo maximum requis.');}
  $content=file_get_contents($file->getPathname());if($content===false){throw new \InvalidArgumentException('Lecture du CSV impossible.');}$parsed=$this->reader->read($content,$this->headers($kind));
  if(!in_array($key,$parsed['headers'],true)){throw new \InvalidArgumentException('Colonne de rapprochement obligatoire : '.$key);}
  return $this->db->transactional(function()use($u,$kind,$organization,$def,$key,$mode,$parsed):array {
   $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374207)')->fetchOne();$created=0;$updated=0;$seen=[];
   foreach($parsed['rows'] as $row){try{
    $values=$row['values'];$identity=mb_strtoupper($values[$key]??'');if($identity==='' || isset($seen[$identity])){throw new \InvalidArgumentException('Clé métier absente ou répétée dans le fichier : '.$key);}$seen[$identity]=true;
    $table=$this->references->table($kind);$matches=$this->db->fetchAllAssociative('SELECT id FROM '.$table.' WHERE organization_id=:o AND upper(data->>:k)=upper(:v) LIMIT 2',['o'=>$organization,'k'=>$key,'v'=>$values[$key]]);
    if(count($matches)>1){throw new \InvalidArgumentException('Rapprochement ambigu pour '.$values[$key]);}$id=$matches[0]['id']??null;
    if($id && $mode==='create'){throw new \InvalidArgumentException('Donnée déjà enregistrée : '.$values[$key].'. Choisissez le mode création / mise à jour si souhaité.');}
    $input=[];if($id){$input=$this->references->get($u,$kind,$id)['fields'];foreach($def['fields'] as $k=>$f){if($f['type']==='bool'){$input[$k]=!empty($input[$k])?'1':'0';}}}
    foreach($values as $k=>$v){$spec=$def['fields'][$k];if($spec['type']==='relation' && $v!==''){$v=$this->resolve($u,$spec['target'],$v);}elseif($spec['type']==='bool'){$lower=mb_strtolower($v);if(!in_array($lower,['','0','1','oui','non','yes','no','true','false'],true)){throw new \InvalidArgumentException($spec['label'].' : utilisez oui/non ou 1/0.');}$v=in_array($lower,['1','oui','yes','true'],true)?'1':'0';}elseif(in_array($spec['type'],['number','integer'],true) && $v!==''){$v=str_replace(',','.',$v);}$input[$k]=$v;}
    $this->references->save($u,$kind,$input,$organization,$id);if($id){$updated++;}else{$created++;}
   }catch(\InvalidArgumentException $e){throw new \InvalidArgumentException('Enregistrement '.$row['record'].' : '.$e->getMessage().' Aucun enregistrement importé.',0,$e);}
   catch(\Doctrine\DBAL\Exception $e){throw new \InvalidArgumentException('Enregistrement '.$row['record'].' : conflit de données ou de contrainte. Aucun enregistrement importé.',0,$e);}}
   $result=['created'=>$created,'updated'=>$updated,'total'=>$created+$updated];$this->audit->log($u,'reference.csv_import',$kind,$result+['mode'=>$mode,'organization'=>$organization]);return $result;
  });
 }
}
