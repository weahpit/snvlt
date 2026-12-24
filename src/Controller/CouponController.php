<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CouponController extends AbstractController
{
    #[Route('/coupon', name: 'app_coupon')]
    public function index(Request $request): Response
    {
        return $this->render('coupon/index.html.twig');
    }
    #[Route('/getCouponAccess', name: 'get_coupon_access')]
    public function get_infos(Request $request): Response
    {

        return $this->render('coupon/infos.html.twig');
    }

}
