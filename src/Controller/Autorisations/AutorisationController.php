<?php

namespace App\Controller\Autorisations;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AutorisationController extends AbstractController
{
    #[Route('/autorisations', name: 'app_autorisation')]
    public function index(): Response
    {
        return $this->render('autorisation/index.html.twig', [
            'controller_name' => 'AutorisationController',
        ]);
    }
}
