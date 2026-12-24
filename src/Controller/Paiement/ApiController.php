<?php

namespace App\Controller\Paiement;

use App\Repository\DemandeAutorisation\TypeDemandeRepository;
use App\Repository\Paiement\CatalogueServicesRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class ApiController extends AbstractController
{
    #[Route('/categories_activite', name: 'api_get_categories_activite', methods: ['GET'])]
    public function getCategoriesActivite(TypeDemandeRepository $repo): JsonResponse
    {
        $categories = $repo->findAll();
        $data = [];
        foreach ($categories as $categorie) {
            $data[] = [
                'id' => $categorie->getId(),
                'label' => $categorie->getLibelle(),
            ];
        }
        return $this->json($data);
    }

    #[Route('/services_by_type_and_category', name: 'api_get_services_by_type_and_category', methods: ['GET'])]
	public function getServicesByTypeAndCategory(Request $request, CatalogueServicesRepository $repo): JsonResponse
		{
			$criteria = [];
			if ($request->query->get('type_paiement_id')) {
				$criteria['typePaiement'] = $request->query->get('type_paiement_id');
			}
			if ($request->query->get('type_demande_id')) {
				$criteria['typeDemande'] = $request->query->get('type_demande_id');
			}
			if ($request->query->get('type_demandeur_id')) {
				$criteria['type_demandeur'] = $request->query->get('type_demandeur_id');
			}

			if ($request->query->get('pef_id')) {
				// tu peux adapter ici selon la logique métier
				$services = $repo->findBy(['typeDemande' => $criteria['typeDemande'] ?? null]);
			} else {
				$services = $repo->findBy($criteria);
			}

			$data = [];
			foreach ($services as $service) {
				$data[] = [
					'id' => $service->getId(),
					'label' => $service->getDesignation(),
					'montant' => $service->getMontantFcfa(),
				];
			}

			return $this->json($data);
		}
}
