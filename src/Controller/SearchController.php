<?php
namespace App\Controller;
use App\Service\{OperationService,ScopeService,ExerciseService};
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
#[IsGranted('ROLE_USER')]
final class SearchController extends AbstractController {
 #[Route('/recherche',name:'app_search',methods:['GET'])]
 public function search(Request $r,OperationService $operations,Connection $db,ScopeService $scope,ExerciseService $e): Response {
  $q=mb_substr(trim($r->query->getString('q')),0,100);$rows=[];
  if(mb_strlen($q)>=2){foreach($operations->rows($this->getUser()) as $x){if(mb_stripos($x['reference'].' '.$x['description'],$q)!==false){$rows[]=$x;}}}
  return $this->render('system/search.html.twig',['q'=>$q,'rows'=>$rows]);
 }
}
