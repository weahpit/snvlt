<?php
namespace App\Controller;
use App\Service\ApplicationOptions;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
final class ApplicationOptionsController extends AbstractController
{
    #[Route('/admin/options',name: 'admin_options',methods: ['GET'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function index(ApplicationOptions $options): Response
    { return $this->render('admin/options.html.twig',['image'=>$options->image()]); }
    #[Route('/admin/options/image',name: 'admin_options_image',methods: ['POST'])]
    #[IsGranted('ROLE_SUPER_ADMIN')]
    public function upload(Request $r,ApplicationOptions $options): Response
    {
        if (!$this->isCsrfTokenValid('options_image',$r->request->getString('_token'))) { throw $this->createAccessDeniedException(); }
        try {
            if ($r->request->getString('reset')==='1') { $options->reset();$this->addFlash('success','Image de forêt par défaut rétablie.'); }
            else { $file=$r->files->get('login_image');if (!$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) { throw new \InvalidArgumentException('Sélectionnez une image.'); }$options->save($file);$this->addFlash('success','Image de connexion mise à jour.'); }
        } catch (\InvalidArgumentException $e) { $this->addFlash('error',$e->getMessage()); }
        catch (\RuntimeException $e) { $this->addFlash('error','Enregistrement impossible. Vérifiez les migrations et les droits du dossier de stockage.'); }
        catch (\RuntimeException $e) { $this->addFlash('error','Enregistrement impossible. Vérifiez les migrations et les droits du dossier de stockage.'); }
        return $this->redirectToRoute('admin_options');
    }
    #[Route('/connexion/image',name: 'app_login_image',methods: ['GET'])]
    public function image(ApplicationOptions $options): Response
    {
        $image=$options->image();if (!$image) { throw $this->createNotFoundException(); }
        return new BinaryFileResponse($options->path($image),200,['Content-Type'=>$image['mime'],'X-Content-Type-Options'=>'nosniff','Content-Disposition'=>'inline']);
    }
}
