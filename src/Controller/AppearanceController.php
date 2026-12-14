<?php
namespace App\Controller;
use App\Service\{AppearanceSettings,SystemSettings,PrivateStorage,AuditService};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
final class AppearanceController extends AbstractController {
 #[Route('/admin/systeme/apparence',name:'admin_appearance',methods:['GET','POST'])]
 #[IsGranted('ROLE_SUPER_ADMIN')]
 public function index(Request $r,AppearanceSettings $a,SystemSettings $s,PrivateStorage $storage,AuditService $audit,\Doctrine\DBAL\Connection $db): Response {
  if($r->isMethod('POST')){if(!$this->isCsrfTokenValid('appearance',$r->request->getString('_token'))){throw $this->createAccessDeniedException();}$file=null;$background=null;
   try{$values=$a->validate($r->request->all('appearance'));$upload=$r->files->get('logo');if($upload instanceof UploadedFile){if($upload->getSize()>5242880){throw new \InvalidArgumentException('Logo : 5 Mo maximum.');}if($r->request->getString('reset_logo')==='1'){throw new \InvalidArgumentException('Choisissez un nouveau logo ou le rétablissement par défaut, pas les deux.');}$file=$storage->save($upload,'photo');}$bg=$r->files->get('background');if($bg instanceof UploadedFile){if($bg->getSize()>5242880 || $r->request->getString('reset_background')==='1'){throw new \InvalidArgumentException('Fond : 5 Mo maximum ; ne combinez pas import et réinitialisation.');}$background=$storage->save($bg,'photo');}$db->transactional(function()use($a,$values,$file,$background,$s,$r,$audit){$a->save($values);if($background){$s->set('app_background',$background['name']);}if($r->request->getString('reset_background')==='1'){$s->set('app_background','');}if($file){$s->set('app_logo',$file['name']);}if($r->request->getString('reset_logo')==='1'){$s->set('app_logo','');}$audit->log($this->getUser(),'appearance.update','system');});$this->addFlash('success','Identité visuelle enregistrée.');}
   catch(\InvalidArgumentException $e){if($file){$storage->remove($file['name']);}if($background){$storage->remove($background['name']);}$this->addFlash('error',$e->getMessage());}catch(\Throwable $e){if($file){$storage->remove($file['name']);}if($background){$storage->remove($background['name']);}throw $e;}return $this->redirectToRoute('admin_appearance');
  }return $this->render('admin/appearance.html.twig',['appearance'=>$a->values(),'fonts'=>AppearanceSettings::FONTS]);
 }
 #[Route('/portail/apparence.css',name:'app_appearance_css',methods:['GET'])]
 public function css(AppearanceSettings $a): Response {return new Response($a->stylesheet(),200,['Content-Type'=>'text/css; charset=UTF-8','X-Content-Type-Options'=>'nosniff']);}
 #[Route('/portail/apparence/fond',name:'app_brand_background',methods:['GET'])]
 public function background(SystemSettings $s,PrivateStorage $storage): Response {$name=$s->get('app_background');if(!$name){return new BinaryFileResponse($this->getParameter('kernel.project_dir').'/public/images/foret-ivoirienne.svg',200,['Content-Type'=>'image/svg+xml']);}$path=$storage->path($name);$mime=match(pathinfo($path,PATHINFO_EXTENSION)){'jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp',default=>null};if(!$mime){throw $this->createNotFoundException();}return new BinaryFileResponse($path,200,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Content-Disposition'=>'inline']);}
 #[Route('/portail/apparence/logo',name:'app_brand_logo',methods:['GET'])]
 public function logo(SystemSettings $s,PrivateStorage $storage): Response {$name=$s->get('app_logo');if(!$name){throw $this->createNotFoundException();}$path=$storage->path($name);$mime=match(pathinfo($path,PATHINFO_EXTENSION)){'jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp',default=>null};if(!$mime){throw $this->createNotFoundException();}return new BinaryFileResponse($path,200,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Content-Disposition'=>'inline']);}
}