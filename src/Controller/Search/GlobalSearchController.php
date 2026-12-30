<?php

namespace App\Controller\Search;

use App\Entity\User;
use App\Repository\Administration\NotificationRepository;
use App\Repository\MenuPermissionRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use App\Service\GlobalSearchService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GlobalSearchController extends AbstractController
{
    #[Route('/snvlt/recherche-globale', name: 'app_global_search', methods: ['GET'])]
    public function search(
        Request $request,
        GlobalSearchService $globalSearchService,
        MenuRepository $menus,
        MenuPermissionRepository $permissions,
        UserRepository $userRepository,
        NotificationRepository $notification
    ): Response {
        if (!$request->getSession()->has('user_session') || !$this->getUser()) {
            return $this->redirectToRoute('app_login');
        }

        $user = $userRepository->find($this->getUser());
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $query = trim((string) $request->query->get('q', ''));
        $payload = ['query' => $query, 'total' => 0, 'items' => []];
        if (mb_strlen($query) >= 2) {
            $payload = $globalSearchService->search($user, $query);
        }

        if ($request->isXmlHttpRequest() || $request->query->get('format') === 'json') {
            return new JsonResponse($payload);
        }

        $code_groupe = $user->getCodeGroupe() ? $user->getCodeGroupe()->getId() : 0;

        return $this->render('search/global.html.twig', [
            'query' => $payload['query'],
            'results' => $payload['items'],
            'total' => $payload['total'],
            'liste_menus' => $menus->findOnlyParent(),
            'all_menus' => $menus->findAll(),
            'menus' => $permissions->findBy(['code_groupe_id' => $code_groupe]),
            'groupe' => $code_groupe,
            'mes_notifs' => $notification->findBy(['to_user' => $user, 'lu' => false], [], 5, 0),
            'liste_parent' => $permissions,
        ]);
    }
}
