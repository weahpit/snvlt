<?php

namespace App\Controller\References\DemandeAutorisation;

use App\Controller\References\BaseReferenceController;
use App\Entity\References\TypesDemandeur;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\MenuRepository;
use App\Repository\Administration\NotificationRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

#[Route('/admin/reference/types-demandeur')]
class TypesDemandeurController extends BaseReferenceController
{
    public function __construct()
    {
        $this->entityClass = TypesDemandeur::class;
        $this->entityName = 'app_types_demandeur';
        $this->title = 'Types de Demandeur';
    }

    #[Route('/', name: 'app_types_demandeur_index', methods: ['GET'])]
    public function index(MenuRepository $menus, NotificationRepository $notification, MenuPermissionRepository $permissions, UserRepository $userRepository): Response
    {
        return parent::index($menus, $notification, $permissions, $userRepository);
    }

    #[Route('/data', name: 'app_types_demandeur_data', methods: ['GET'])]
    public function getData(EntityManagerInterface $em): JsonResponse
    {
        return parent::getData($em);
    }

    #[Route('/save', name: 'app_types_demandeur_save', methods: ['POST'])]
    public function save(Request $request, EntityManagerInterface $em): JsonResponse
    {
        return parent::save($request, $em);
    }

    #[Route('/delete/{id}', name: 'app_types_demandeur_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        return parent::delete($id, $em);
    }
}
