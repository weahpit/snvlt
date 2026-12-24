<?php

namespace App\EventListeners;


use App\Controller\Services\ImportProspectionFcService;
use App\Controller\Services\ImportProspectionService;
use App\Entity\Autorisation\Attribution;
use App\Entity\References\Foret;
use App\Events\Administration\AddFicheProspectionEvent;
use App\Events\Administration\AddFicheProspectionFcEvent;
use App\Events\Autorisation\AddAttributionEvent;
use App\Events\Autorisation\AddRepriseEvent;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;

class InventaireFcListener
{
    public function __construct( private ImportProspectionFcService $prospectionService,
        private LoggerInterface $logger)
    {
    }

    public function onFicheProspectionFcAdd(AddFicheProspectionFcEvent $event){
        $fichier = $event->getFicheProspectionFc()->getLienComplet();

        $this->replaceComma($fichier);

        $this->prospectionService->importCsvProspectionTemp($fichier, $event->getFicheProspectionFc());

        $this->logger->info("Fichier Temporaire enregistré");
    }

    public function replaceComma ($chemin_fichier){
        //Ouvre le fichier en écriture
            $fichier = fopen($chemin_fichier, 'r+');

        //Remplacer les points-virgules(;) en (,)
        $contenu = file_get_contents($chemin_fichier);
        $contenu_modifie = str_replace(';', ',', $contenu);


        //Ecriture et enregistrement des modifications
        fwrite($fichier, $contenu_modifie);
        fclose($fichier);
    }
}