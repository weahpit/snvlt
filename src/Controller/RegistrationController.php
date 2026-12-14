<?php
namespace App\Controller;
use App\Entity\User;
use App\Security\{PasswordPolicy,HumanChallenge,AttemptGuard};
use App\Service\{AuditService,ScopeService};
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final class RegistrationController extends AbstractController {
 public function __construct(#[Autowire('%env(MAIL_FROM)%')] private string $from) {}
 #[Route('/inscription',name:'app_register',methods:['GET','POST'])]
 public function register(Request $r,Connection $db,EntityManagerInterface $em,HumanChallenge $human,AttemptGuard $guard,PasswordPolicy $policy,UserPasswordHasherInterface $hasher,MailerInterface $mailer,AuditService $audit): Response {
  if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('register',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
   $keys=$guard->keys('signup:'.$r->request->getString('email'),$r->getClientIp()??'unknown');
   try{
    if($guard->remaining($keys)>0 || !$human->check($r)){$guard->fail($keys);throw new \InvalidArgumentException('Vérification anti-robot incorrecte ou limite atteinte.');}
    $guard->fail($keys);$email=mb_strtolower(trim($r->request->getString('email')));$first=trim($r->request->getString('first'));$last=trim($r->request->getString('last'));$mobile=trim($r->request->getString('mobile'));$oid=$r->request->getString('organization');$operator=$r->request->getString('operator');$pw='Snv!'.bin2hex(random_bytes(10)).'A9';
    if(!filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>180 || !$first || !$last || mb_strlen($first.' '.$last)>100 || mb_strlen($mobile)>30 || !Uuid::isValid($oid)){throw new \InvalidArgumentException('Informations invalides.');}
    if(!in_array($operator,User::OPERATORS,true)){throw new \InvalidArgumentException('Type opérateur invalide.');}$policy->validate($pw);
    $org=$db->fetchAssociative('SELECT o.*,u.email AS manager_email FROM snvlt_organization o JOIN app_user u ON u.id=o.manager_id WHERE o.id=:id AND o.operator_key=:operator AND o.active=true AND u.active=true',['id'=>$oid,'operator'=>$operator]);if(!$org){throw new \InvalidArgumentException('Organisation sans responsable disponible.');}
    $u=(new User())->setEmail($email)->setNames($first,$last)->setMobile($mobile)->setOrganizationId($oid)->setStructureName($org['name'])->setOperatorKey($org['operator_key'])->setActive(false)->setMustChangePassword(true)->setRoles(['ROLE_USER']);$u->setPassword($hasher->hashPassword($u,$pw));
    $token=bin2hex(random_bytes(32));$id=Uuid::v7()->toRfc4122();
    $db->transactional(function()use($db,$em,$u,$id,$token,$oid,$audit,$org):void{
     if($db->fetchOne('SELECT id FROM app_user WHERE email=:e',['e'=>$u->getEmail()])){throw new \InvalidArgumentException('Une demande ne peut pas être enregistrée avec ces informations.');}
     $em->persist($u);$em->flush();$db->insert('snvlt_registration',['id'=>$id,'user_id'=>$u->getId(),'organization_id'=>$oid,'token_hash'=>hash('sha256',$token),'created_at'=>time(),'expires_at'=>time()+604800]);
     $audit->notify($org['manager_id'],'Nouvelle demande d’adhésion','structure_registrations');$audit->log(null,'registration.submit',$id);
    });
    $url=$this->generateUrl('structure_registration_review',['id'=>$id,'token'=>$token],UrlGeneratorInterface::ABSOLUTE_URL);
    $credential="Identifiant : ".$email."\nMot de passe provisoire : ".$pw."\nLe compte reste bloqué jusqu’à l’approbation de l’adhésion. Vous devrez remplacer ce mot de passe lors de votre première connexion. Ne partagez pas ces identifiants.";
    $failed=false;
    foreach([[$email,'SNVLT · Votre demande d’inscription',"Votre demande d’inscription a été enregistrée.\n".$credential],[$org['manager_email'],'SNVLT · Adhésion à valider',"Demande d’adhésion de ".$first.' '.$last.".\n".$credential."\n\nExaminez la demande dans votre espace :\n".$url."\nLien de validation valable 7 jours."]] as [$recipient,$subject,$message]){
     try{$mailer->send((new Email())->from($this->from)->to($recipient)->subject($subject)->text($message));}catch(\Throwable){$failed=true;$audit->log(null,'registration.mail_failed',$id);}
    }
    unset($pw,$credential,$message);
    if($failed){$this->addFlash('warning','Demande enregistrée, mais au moins un email n’a pas pu être remis au transport. Contactez votre responsable pour régénérer les identifiants.');}
    if(!$failed){$this->addFlash('success','Demande enregistrée. Les identifiants provisoires sont transmis par email à vous et à votre responsable. L’accès nécessite son approbation.');}return $this->redirectToRoute('app_login');
   }catch(\InvalidArgumentException $e){$this->addFlash('error',$e->getMessage());}
  }
  return $this->render('security/register.html.twig',['operators'=>User::OPERATORS,'form'=>$r->isMethod('POST')?array_intersect_key($r->request->all(),array_flip(['first','last','email','mobile','operator','organization'])):[],'organizations'=>$db->fetchAllAssociative('SELECT o.id,o.name,o.operator_key FROM snvlt_organization o JOIN app_user u ON u.id=o.manager_id WHERE o.active=true AND u.active=true ORDER BY o.name'),'question'=>$human->issue($r)]);
 }
 #[Route('/structure/adhesions/{id}/identifiants',name:'structure_registration_credentials',methods:['POST'])]
 #[IsGranted('ROLE_USER')]
 public function credentials(string $id,Request $r,Connection $db,EntityManagerInterface $em,UserPasswordHasherInterface $hasher,MailerInterface $mailer,AuditService $audit): Response {
  if(!Uuid::isValid($id)){throw $this->createNotFoundException();}if(!$this->isCsrfTokenValid('credentials_'.$id,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
  $row=$db->fetchAssociative('SELECT * FROM snvlt_registration WHERE id=:id',['id'=>$id]);if(!$row){throw $this->createNotFoundException();}$this->manager($row,$db);
  $user=$em->find(User::class,$row['user_id']);if(!$user || !$user->mustChangePassword() || $row['status']==='rejected'){throw $this->createAccessDeniedException('Les identifiants ne sont pas provisoires ou la demande est refusée.');}
  $org=$db->fetchAssociative('SELECT o.*,u.email AS manager_email FROM snvlt_organization o JOIN app_user u ON u.id=o.manager_id WHERE o.id=:id',['id'=>$row['organization_id']]);
  $pw='Snv!'.bin2hex(random_bytes(10)).'A9';$user->setPassword($hasher->hashPassword($user,$pw));$em->flush();$db->executeStatement('UPDATE snvlt_session SET revoked=true WHERE user_id=:u',['u'=>$user->getId()]);$audit->log($this->getUser(),'registration.credentials_reissued',$id);
  $failed=false;foreach([$user->getEmail(),$org['manager_email']] as $recipient){try{$mailer->send((new Email())->from($this->from)->to($recipient)->subject('SNVLT · Nouveaux identifiants provisoires')->text("Identifiant : ".$user->getEmail()."\nNouveau mot de passe provisoire : ".$pw."\nLe précédent mot de passe n’est plus valable. Changement obligatoire à la première connexion après approbation."));}catch(\Throwable){$failed=true;$audit->log($this->getUser(),'registration.mail_failed',$id);}}
  unset($pw);$this->addFlash($failed?'warning':'success',$failed?'Identifiants régénérés mais remise email incomplète. Vérifiez le transport mail avant une nouvelle tentative.':'Nouveaux identifiants transmis aux deux destinataires.');return $this->redirectToRoute('structure_registrations');
 }
 private function manager(array $row,Connection $db): void {
  if($this->isGranted('ROLE_SUPER_ADMIN')){return;}$manager=$db->fetchOne('SELECT manager_id FROM snvlt_organization WHERE id=:id',['id'=>$row['organization_id']]);if($manager!==$this->getUser()->getId()){throw $this->createAccessDeniedException();}
 }
 #[Route('/structure/adhesions',name:'structure_registrations',methods:['GET'])]
 #[IsGranted('ROLE_USER')]
 public function list(Connection $db): Response {
  $sql='SELECT r.*,u.display_name,u.email,u.must_change_password,o.name AS organization FROM snvlt_registration r JOIN app_user u ON u.id=r.user_id JOIN snvlt_organization o ON o.id=r.organization_id';$params=[];
  if(!$this->isGranted('ROLE_SUPER_ADMIN')){$sql.=' WHERE o.manager_id=:u';$params['u']=$this->getUser()->getId();}
  return $this->render('structure/registrations.html.twig',['rows'=>$db->fetchAllAssociative($sql.' ORDER BY r.created_at DESC LIMIT 200',$params),'groups'=>$db->fetchAllAssociative('SELECT id,name FROM system_group WHERE owner_id=:u',['u'=>$this->getUser()->getId()])]);
 }
 #[Route('/structure/adhesions/{id}',name:'structure_registration_review',methods:['GET','POST'])]
 #[IsGranted('ROLE_USER')]
 public function review(string $id,Request $r,Connection $db,EntityManagerInterface $em,AuditService $audit): Response {
  if(!Uuid::isValid($id)){throw $this->createNotFoundException();}$row=$db->fetchAssociative('SELECT * FROM snvlt_registration WHERE id=:id',['id'=>$id]);if(!$row){throw $this->createNotFoundException();}$this->manager($row,$db);
  if($r->query->has('token') && ((int)$row['expires_at']<time() || !hash_equals($row['token_hash'],hash('sha256',$r->query->getString('token'))))){throw $this->createAccessDeniedException('Lien expiré. Utilisez la liste des demandes.');}
  if(!$r->isMethod('POST')){return $this->redirectToRoute('structure_registrations');}
  if(!$this->isCsrfTokenValid('registration_'.$id,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
  $approve=$r->request->getString('decision')==='approved';$group=$r->request->getString('group');
  $db->transactional(function()use($db,$em,$id,$approve,$group,$audit):void {
   $row=$db->fetchAssociative('SELECT * FROM snvlt_registration WHERE id=:id FOR UPDATE',['id'=>$id]);$this->manager($row,$db);if($row['status']!=='pending'){throw $this->createAccessDeniedException('Demande déjà traitée.');}
   $u=$em->find(User::class,$row['user_id']);if($approve){
    if(!Uuid::isValid($group)){throw $this->createAccessDeniedException('Groupe de votre organisation requis.');}
    $g=$db->fetchAssociative('SELECT g.* FROM system_group g JOIN app_user owner ON owner.id=g.owner_id WHERE g.id=:g AND owner.organization_id=:o AND g.system=false',['g'=>$group,'o'=>$row['organization_id']]);if(!$g || (!$this->isGranted('ROLE_SUPER_ADMIN') && $g['owner_id']!==$this->getUser()->getId())){throw $this->createAccessDeniedException();}
    $u->setGroup($em->find(\App\Entity\SystemGroup::class,$group))->setActive(true);$em->flush();
   }
   $db->update('snvlt_registration',['status'=>$approve?'approved':'rejected','decided_by'=>$this->getUser()->getId()],['id'=>$id]);$audit->log($this->getUser(),'registration.'.($approve?'approved':'rejected'),$id);$audit->notify($u->getId(),$approve?'Adhésion approuvée':'Adhésion refusée','app_profile');
  });$this->addFlash('success','Décision enregistrée.');return $this->redirectToRoute('structure_registrations');
 }
}
