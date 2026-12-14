<?php
namespace App\Service;
final class CsvReferenceReader {
 public const MAX_BYTES=5242880;
 public const MAX_ROWS=2000;
 public function read(string $content,array $allowed): array {
  if($content==='' || strlen($content)>self::MAX_BYTES){throw new \InvalidArgumentException('CSV vide ou supérieur à 5 Mo.');}
  if(str_contains($content,"\0")){throw new \InvalidArgumentException('Enregistrez le CSV en UTF-8, pas en UTF-16.');}
  $content=preg_replace('/^\xEF\xBB\xBF/','',$content);
  if(!mb_check_encoding($content,'UTF-8')){$content=mb_convert_encoding($content,'UTF-8','Windows-1252');}
  $content=str_replace(["\r\n","\r"],"\n",$content);
  $first=strtok($content,"\n");if($first===false){throw new \InvalidArgumentException('Entête CSV absent.');}
  $delimiters=[';',',',"\t"];$delimiter=';';$best=0;
  foreach($delimiters as $d){$n=count(str_getcsv($first,$d,'"',''));if($n>$best){$best=$n;$delimiter=$d;}}
  $stream=fopen('php://temp','w+');fwrite($stream,$content);rewind($stream);
  try{
   $raw=fgetcsv($stream,null,$delimiter,'"','');if($raw===false){throw new \InvalidArgumentException('Entête CSV absent.');}
   $headers=[];foreach($raw as $header){$header=strtolower(trim((string)$header));if($header==='' || !in_array($header,$allowed,true)){throw new \InvalidArgumentException('Colonne inconnue : '.($header?:'(vide)').'. Téléchargez le modèle CSV.');}if(in_array($header,$headers,true)){throw new \InvalidArgumentException('Colonne répétée : '.$header);}$headers[]=$header;}
   $rows=[];$record=1;while(($cells=fgetcsv($stream,null,$delimiter,'"',''))!==false){$record++;if(!array_filter($cells,fn($cell)=>trim((string)$cell)!=='')){continue;}
    if(count($rows)>=self::MAX_ROWS){throw new \InvalidArgumentException('Import limité à 2 000 enregistrements par fichier.');}
    if(count($cells)!==count($headers)){throw new \InvalidArgumentException('Enregistrement '.$record.' : nombre de colonnes incorrect.');}
    $values=[];foreach($cells as $i=>$value){$value=trim((string)$value);if(mb_strlen($value)>500){throw new \InvalidArgumentException('Enregistrement '.$record.' : cellule supérieure à 500 caractères.');}$values[$headers[$i]]=$value;}
    $rows[]=['record'=>$record,'values'=>$values];
   }
   if(!$rows){throw new \InvalidArgumentException('Aucune ligne de données à importer.');}return ['headers'=>$headers,'rows'=>$rows,'delimiter'=>$delimiter];
  }finally{fclose($stream);}
 }
}
