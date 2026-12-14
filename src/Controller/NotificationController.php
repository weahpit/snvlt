<?php
namespace App\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
#[IsGranted('ROLE_USER')]
final class NotificationController extends AbstractController {
 #[Route('/notifications',name:'app_notification_feed',methods:['GET'])]
 public function feed(Connection $db): Response {return $this->json($db->fetchAllAssociative('SELECT id,title,read_at FROM snvlt_notification WHERE user_id=:u ORDER BY created_at DESC LIMIT 20',['u'=>$this->getUser()->getId()]));}
 #[Route('/notifications/{id}',name:'app_notification_open',methods:['POST'])]
 public function open(string $id,Request $r,Connection $db,RouterInterface $router): Response {
  if(!Uuid::isValid($id) || !$this->isCsrfTokenValid('notification_'.$id,$r->request->getString('_token'))){throw $this->createAccessDeniedException();}
  $n=$db->fetchAssociative('SELECT * FROM snvlt_notification WHERE id=:id AND user_id=:u',['id'=>$id,'u'=>$this->getUser()->getId()]);if(!$n){throw $this->createNotFoundException();}
  $db->update('snvlt_notification',['read_at'=>time()],['id'=>$id]);$route=$n['target_route'];if(!in_array($route,['app_profile','structure_registrations','app_operations','app_reports','app_dashboard'],true) || !$router->getRouteCollection()->get($route)){$route='app_dashboard';}
  return $this->redirectToRoute($route,json_decode($n['target_params'],true,512,JSON_THROW_ON_ERROR));
 }
}
