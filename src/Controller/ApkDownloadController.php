<?php
namespace App\Controller;
use App\Service\PrivateStorage;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Response,BinaryFileResponse};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
final class ApkDownloadController extends AbstractController {
 #[Route('/mobile/apk',name:'app_apk_download',methods:['GET'])]
 #[IsGranted('ROLE_USER')]
 public function download(Connection $db,PrivateStorage $s): Response {$a=$db->fetchAssociative('SELECT * FROM snvlt_apk WHERE active=true');if(!$a){throw $this->createNotFoundException();}$r=new BinaryFileResponse($s->path($a['file_name']),200,['Content-Type'=>'application/vnd.android.package-archive','X-Content-Type-Options'=>'nosniff']);$r->setContentDisposition('attachment','SNVLT-Mobile.apk');return $r;}
}
