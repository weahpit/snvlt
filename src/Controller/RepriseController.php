<?php

namespace App\Controller;

use App\Controller\Services\AdministrationService;
use App\Entity\References\Exploitant;
use App\Repository\Autorisations\RepriseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Admin\Exercice;
use App\Entity\Autorisation\Reprise;
use App\Entity\Autorisation\Attribution;

class RepriseController extends AbstractController
{
    public function __construct(private AdministrationService $administrationService, private ManagerRegistry $registry)
    {

    }

    #[Route('/reprises', name: 'liste_reprises')]
    public function index(): Response
    {

        $exercice = $this->registry->getRepository(Exercice::class)->findOneBy([], ['id' => 'DESC']);

        $reprises = [];
        $totalRepriseExercice = $this->registry->getRepository(Reprise::class)->findBy(['exercice'=>$exercice]);
        foreach ($totalRepriseExercice as $reprise) {

            $attribution = $this->registry->getRepository(Attribution::class)->findOneBy(['id'=>$reprise->getCodeAttribution()]);

            $reprises[] = [
                'raisonSocial'=> $attribution->getCodeExploitant()->getRaisonSocialeExploitant(),
                'autorisation'=> $reprise->getNumeroAutorisation(). " du ". $reprise->getDateAutorisation()->format('d/m/Y'),
                'pef' => $attribution->getCodeForet()->getNumeroForet(),
                'marteau' => $attribution->getCodeexploitant()->getMarteauExploitant(),
                'code' => $attribution->getCodeexploitant()->getNumeroExploitant(),

            ];
        }

        return $this->render('reprises/index.html.twig', [
            'reprises' => $reprises,
            'exo'=>$exercice
        ]);
    }

    #[Route('/pdf_reprise', name: 'liste_reprise_pdf')]
    public function liste(): Response
    {
        $exercice = $this->registry->getRepository(Exercice::class)->findOneBy([], ['id' => 'DESC']);

        $reprises = [];
        $totalRepriseExercice = $this->registry->getRepository(Reprise::class)->findBy(['exercice'=>$exercice]);
        foreach ($totalRepriseExercice as $reprise) {

            $attribution = $this->registry->getRepository(Attribution::class)->findOneBy(['id'=>$reprise->getCodeAttribution()]);

            $reprises[] = [
                'raisonSocial'=> $attribution->getCodeExploitant()->getRaisonSocialeExploitant(),
                'autorisation'=> $reprise->getNumeroAutorisation(). " du ". $reprise->getDateAutorisation()->format('d/m/Y'),
                'pef' => $attribution->getCodeForet()->getNumeroForet(),
                'marteau' => $attribution->getCodeexploitant()->getMarteauExploitant(),
                'code' => $attribution->getCodeexploitant()->getNumeroExploitant(),

            ];
        }


        return $this->render('reprises/liste.html.twig', [
            'reprises'=>$reprises
        ]);

    }

    public function listeRepriseParExploitant(int $id_exploitant,int $id_exercice): array
    {
        $liste_reprise = array();
        $exercice = $this->registry->getRepository(Exercice::class)->find($id_exercice);
        $exploitant = $this->registry->getRepository(Exploitant::class)->find($id_exploitant);

        if ($exercice && $exploitant){
            $attributions = $this->registry->getRepository(Attribution::class)->findBy(['code_exploitant'=>$exploitant, 'exercice'=>$exercice]);
            foreach ($attributions as $attribution){
                $reprise = $this->registry->getRepository(Reprise::class)->findOneBy(['code_attribution'=>$attribution]);
                if ($reprise){
                    $liste_reprise[] = array(
                        'id_reprise'=>$reprise->getId(),
                        'pef'=>$reprise->getCodeAttribution()->getCodeForet() ? $reprise->getCodeAttribution()->getCodeForet()->getNumeroForet() : "-"
                    );
                }
            }
        }

        return  $liste_reprise ;
    }
}
