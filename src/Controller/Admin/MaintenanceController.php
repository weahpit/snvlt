<?php

namespace App\Controller\Admin;

use App\Controller\Services\OptionsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MaintenanceController extends AbstractController
{
    public function __construct(private OptionsService $optionsService)
    {
    }

    #[Route('/maintenance', name: 'app_admin_maintenance')]
    public function index(): Response
    {
        $Snvlt_en_ligne = $this->optionsService->findValue("maintenance_snvlt_app");

        if ($Snvlt_en_ligne = "0"){
            return $this->redirectToRoute("app_login");
        } else {
            return $this->render('admin/maintenance/index.html.twig');
        }

    }
}
