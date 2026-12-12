<?php
namespace App\Controller;
use App\Entity\User;
use App\Service\DatabaseReadiness;
use App\Security\{HumanChallenge, PasswordPolicy};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};
use Symfony\Component\Routing\Attribute\Route;
final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET','POST'])]
    public function login(Request $r, HumanChallenge $human, EntityManagerInterface $em, PasswordPolicy $policy, DatabaseReadiness $readiness): Response
    {
        if ($this->getUser()) { return $this->redirectToRoute('app_dashboard'); }
        $status=$readiness->status();
        $initialized=$status==='ready' && $em->getRepository(User::class)->count([])>0;
        $response=$this->render('security/login.html.twig', ['password_max'=>$policy->getMaximum(),'question'=>$human->issue($r), 'last_email'=>$r->getSession()->get('last_email',''), 'initialized'=>$initialized,'database_status'=>$status]);
        if ($status!=='ready') { $response->setStatusCode(Response::HTTP_SERVICE_UNAVAILABLE); }
        return $response;
    }
    #[Route('/connexion/code', name: 'app_otp', methods: ['GET','POST'])]
    public function code(Request $r): Response
    {
        if ($this->getUser()) { return $this->redirectToRoute('app_dashboard'); }
        $pending=$r->getSession()->get('pending_login');
        if (!$pending || $pending['expires']<time()) { $r->getSession()->remove('pending_login'); return $this->redirectToRoute('app_login'); }
        return $this->render('security/code.html.twig');
    }
    #[Route('/deconnexion', name: 'app_logout', methods: ['POST'])]
    public function logout(): never { throw new \LogicException('Intercepté par le pare-feu.'); }
}
