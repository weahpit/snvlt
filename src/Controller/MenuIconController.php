<?php
namespace App\Controller;
use App\Service\{PrivateStorage,SystemSettings};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;
final class MenuIconController extends AbstractController {
 #[Route('/interface/menu/{id}/icone.png',name:'app_menu_icon',methods:['GET'])]
 #[IsGranted('ROLE_USER')]
 public function icon(string $id,SystemSettings $settings,PrivateStorage $storage,\Doctrine\DBAL\Connection $db): Response {
  if(!Uuid::isValid($id) || !$db->fetchOne('SELECT id FROM app_menu WHERE id=:id',['id'=>$id])){throw $this->createNotFoundException();}$name=$settings->get('menu_icon_'.$id);if(!$name || pathinfo($name,PATHINFO_EXTENSION)!=='png'){throw $this->createNotFoundException();}return new BinaryFileResponse($storage->path($name),200,['Content-Type'=>'image/png','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
