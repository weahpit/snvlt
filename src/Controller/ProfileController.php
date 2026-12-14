<?php
namespace App\Controller;
use App\Entity\User;
use App\Security\PasswordPolicy;
use App\Service\{PrivateStorage,AuditService};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
#[IsGranted('ROLE_USER')]
final class ProfileController extends AbstractController {
 #[Route('/profil',name:'app_profile',methods:['GET','POST'])]
 public function profile(Request $r,EntityManagerInterface $em,PasswordPolicy $policy,UserPasswordHasherInterface $hasher,PrivateStorage $storage,AuditService $audit): Response {
  $u=$this->getUser();if($r->isMethod('POST')){
   if(!$this->isCsrfTokenValid('profile',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
   $file=null;
   try{
    $first=trim($r->request->getString('first'));$last=trim($r->request->getString('last'));$email=mb_strtolower(trim($r->request->getString('email')));$mobile=trim($r->request->getString('mobile'));$locale=$r->request->getString('locale');$pw=$r->request->getString('password');
    if(!$first || !$last || mb_strlen($first.' '.$last)>100 || mb_strlen($mobile)>30 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>180 || !in_array($locale,['fr','en'],true)){throw new \InvalidArgumentException('Informations invalides.');}
    if(($email!==$u->getEmail() || $pw!=='') && !$hasher->isPasswordValid($u,$r->request->getString('current_password'))){throw new \InvalidArgumentException('Mot de passe actuel requis pour changer email ou mot de passe.');}
    $other=$em->getRepository(User::class)->findOneBy(['email'=>$email]);if($other && $other->getId()!==$u->getId()){throw new \InvalidArgumentException('Adresse email indisponible.');}
    if($pw!==''){$policy->validate($pw);if(!hash_equals($pw,$r->request->getString('confirm'))){throw new \InvalidArgumentException('Confirmation différente.');}}
    $upload=$r->files->get('photo');if($upload instanceof \Symfony\Component\HttpFoundation\File\UploadedFile){$file=$storage->save($upload,'photo');}
    if($u->mustChangePassword() && $pw!=='' && $hasher->isPasswordValid($u,$pw)){throw new \InvalidArgumentException('Choisissez un mot de passe différent du mot de passe provisoire.');}
    if($u->mustChangePassword() && $pw===''){throw new \InvalidArgumentException('Remplacez votre mot de passe provisoire avant de continuer.');}
    $old=$u->getPhotoName();$u->setNames($first,$last)->setEmail($email)->setMobile($mobile)->setLocale($locale);if($pw!==''){$u->setPassword($hasher->hashPassword($u,$pw))->setMustChangePassword(false);}if($file){$u->setPhotoName($file['name']);}
    $em->flush();if($file && $old){$storage->remove($old);}if($pw!==''){$em->getConnection()->executeStatement('UPDATE snvlt_session SET revoked=true WHERE user_id=:u AND session_key<>:k',['u'=>$u->getId(),'k'=>hash('sha256',$r->getSession()->getId())]);}
    $audit->log($u,'profile.update',$u->getId());$this->addFlash('success','Profil enregistré.');return $this->redirectToRoute('app_profile');
   }catch(\InvalidArgumentException $e){if($file){$storage->remove($file['name']);}$this->addFlash('error',$e->getMessage());}
  }return $this->render('system/profile.html.twig');
 }
 #[Route('/profil/photo',name:'app_photo',methods:['GET'])]
 public function photo(PrivateStorage $s): Response {$name=$this->getUser()->getPhotoName();if(!$name){throw $this->createNotFoundException();}return new BinaryFileResponse($s->path($name),200,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);}
}
