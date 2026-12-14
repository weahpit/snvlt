<?php
namespace App\Controller;
use App\Entity\User;
use App\Security\{EmailCode, AttemptGuard};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_USER')]
final class DashboardController extends AbstractController
{
    public const THEMES = ['blanc'=>'Blanc','image'=>'Background image','foret'=>'Forêt ivoirienne','lagune'=>'Lagune','savane'=>'Savane','cacao'=>'Cacao','indigo'=>'Indigo','ardoise'=>'Ardoise','ivoire'=>'Ivoire','nuit'=>'Nuit'];
    #[Route('/espace', name: 'app_dashboard', methods: ['GET'])]
    public function index(\App\Service\DashboardService $dashboard): Response { return $this->render('dashboard/index.html.twig', ['themes'=>self::THEMES,'data'=>$dashboard->data($this->getUser())]); }
    #[Route('/preferences/theme', name: 'app_theme', methods: ['POST'])]
    public function theme(Request $r, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('theme', $r->request->getString('_token'))) { throw $this->createAccessDeniedException(); }
        $theme=$r->request->getString('theme');
        if (!array_key_exists($theme,self::THEMES)) { throw $this->createNotFoundException(); }
        $this->getUser()->setTheme($theme); $em->flush();
        return $this->redirectToRoute('app_dashboard');
    }
    #[Route('/securite', name: 'app_security', methods: ['GET'])]
    public function security(): Response { return $this->render('dashboard/security.html.twig', ['themes'=>self::THEMES]); }
    #[Route('/securite/double-facteur', name: 'app_2fa_request', methods: ['POST'])]
    public function requestCode(Request $r, EmailCode $codes, AttemptGuard $guard): Response
    {
        if (!$this->isCsrfTokenValid('2fa_change', $r->request->getString('_token'))) { throw $this->createAccessDeniedException(); }
        $u=$this->getUser(); $keys=$guard->keys($u->getEmail(),$r->getClientIp()??'unknown');
        if ($guard->remaining($keys)>0) { $this->addFlash('error','Accès temporairement verrouillé. Réessayez plus tard.'); return $this->redirectToRoute('app_security'); }
        try {
            $id=$codes->issue($u,'preference');
            $r->getSession()->set('pending_preference', ['id'=>$id,'user'=>$u->getId(),'enable'=>!$u->isTwoFactorEnabled(),'expires'=>time()+300]);
            $this->addFlash('success','Un code de confirmation a été envoyé à votre adresse email.');
        } catch (\RuntimeException $e) { $this->addFlash('error',$e->getMessage()); }
        return $this->redirectToRoute('app_security');
    }
    #[Route('/securite/double-facteur/confirmer', name: 'app_2fa_confirm', methods: ['POST'])]
    public function confirm(Request $r, EmailCode $codes, EntityManagerInterface $em, AttemptGuard $guard): Response
    {
        if (!$this->isCsrfTokenValid('2fa_confirm', $r->request->getString('_token'))) { throw $this->createAccessDeniedException(); }
        $p=$r->getSession()->get('pending_preference'); $u=$this->getUser(); $keys=$guard->keys($u->getEmail(),$r->getClientIp()??'unknown');
        if ($guard->remaining($keys)>0) { $this->addFlash('error','Accès temporairement verrouillé. Réessayez plus tard.'); }
        elseif ($p && $p['user']===$u->getId() && $p['expires']>=time() && $codes->verify($p['id'],$u->getId(),'preference',trim($r->request->getString('code')))) {
            $u->setTwoFactorEnabled($p['enable']); $em->flush(); $r->getSession()->remove('pending_preference');
            $this->addFlash('success','Préférence de sécurité mise à jour.');
        } else { $guard->fail($keys); $this->addFlash('error','Code invalide ou expiré.'); }
        return $this->redirectToRoute('app_security');
    }
}
