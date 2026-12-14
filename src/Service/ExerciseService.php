<?php
namespace App\Service;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
final class ExerciseService {
 public function __construct(private Connection $db,private RequestStack $requests) {}
 public function admin(User $u): bool {return (bool)array_intersect(['ROLE_ADMIN','ROLE_SUPER_ADMIN'],$u->getRoles());}
 public function allowed(User $u): array {
  if ($this->admin($u)) {return $this->db->fetchAllAssociative('SELECT * FROM snvlt_exercise ORDER BY year DESC');}
  return $this->db->fetchAllAssociative('SELECT * FROM snvlt_exercise WHERE (closed=false AND CURRENT_DATE BETWEEN starts_on AND ends_on) OR (extended_until IS NOT NULL AND CURRENT_DATE>ends_on AND CURRENT_DATE<=extended_until) ORDER BY year DESC');
 }
 public function select(User $u,string $id): void {
  if ($id==='') {$allowed=$this->allowed($u);if(!$allowed){throw new AccessDeniedException('Aucun exercice ouvert ou prolongé. Contactez le Super Admin.');}$id=(string)$allowed[0]['id'];}
  if (!Uuid::isValid($id) || !in_array($id,array_column($this->allowed($u),'id'),true)) {throw new AccessDeniedException('Exercice non autorisé.');}
  $this->requests->getSession()->set('snvlt_exercise',$id);
 }
 public function current(User $u): ?array {
  $id=$this->requests->getSession()->get('snvlt_exercise');foreach($this->allowed($u) as $e) {if($e['id']===$id){return $e;}}return null;
 }
 public function requireId(User $u): string { $e=$this->current($u);if(!$e){throw new AccessDeniedException('Choisissez un exercice autorisé.');}return $e['id']; }
 public function create(int $year): void {
  if($year<2000 || $year>2200){throw new \InvalidArgumentException('Année invalide.');}
  $this->db->transactional(function()use($year):void {
   $this->db->executeQuery('SELECT pg_advisory_xact_lock(9374204)')->fetchOne();
   if($this->db->fetchOne('SELECT id FROM snvlt_exercise WHERE year=:y',['y'=>$year])){throw new \InvalidArgumentException('Exercice déjà créé.');}
   $latest=$this->db->fetchOne('SELECT MAX(year) FROM snvlt_exercise');if($latest && $year<=(int)$latest){throw new \InvalidArgumentException('Le nouvel exercice doit suivre le précédent.');}
   $this->db->executeStatement('UPDATE snvlt_exercise SET closed=true WHERE closed=false');
   $this->db->insert('snvlt_exercise',['id'=>Uuid::v7()->toRfc4122(),'year'=>$year,'starts_on'=>$year.'-01-01','ends_on'=>$year.'-12-31','closed'=>'false']);
  });
 }
 public function extend(string $id,string $date): void {
  if(!Uuid::isValid($id)){throw new \InvalidArgumentException('Identifiant invalide.');}
  $e=$this->db->fetchAssociative('SELECT * FROM snvlt_exercise WHERE id=:id',['id'=>$id]);$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
  $latest=(int)$this->db->fetchOne('SELECT MAX(year) FROM snvlt_exercise');$previous=(int)$this->db->fetchOne('SELECT MAX(year) FROM snvlt_exercise WHERE year<:y',['y'=>$latest]);if(!$e || !filter_var($e['closed'],FILTER_VALIDATE_BOOL) || (int)$e['year']!==$previous || !$d || $d->format('Y-m-d')!==$date || $date<=$e['ends_on'] || $d> (new \DateTimeImmutable($e['ends_on']))->modify('+3 months')){throw new \InvalidArgumentException('Prolongation limitée aux trois mois après la fin de l’exercice.');}
  $this->db->update('snvlt_exercise',['extended_until'=>$date],['id'=>$id]);
 }
}
