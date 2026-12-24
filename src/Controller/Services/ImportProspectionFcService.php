<?php

namespace App\Controller\Services;

use App\Entity\Administration\FicheProspectionFc;
use App\Entity\Administration\InventaireForestier;
use App\Entity\Administration\ProspectionTemp;
use App\Entity\DocStats\Saisie\Lignepagebcbgfh;
use App\Entity\DocStats\Saisie\Lignepagebcbp;
use App\Entity\DocStats\Saisie\Lignepagebrh;
use App\Entity\DocStats\Saisie\Lignepagecp;
use App\Entity\References\Essence;
use App\Entity\References\ZoneHemispherique;
use App\Repository\Administration\ProspectionTempRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use League\Csv\Reader;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpFoundation\JsonResponse;

class ImportProspectionFcService
{
    public function __construct(
        private LoggerInterface $logger,
        private EntityManagerInterface $em,
         private ManagerRegistry $registry,
         private  Utils $utils)
    {

    }
    public function importCsvProspectionTemp(string $fichier, FicheProspectionFc $code_prospection):void
    {


        $prospections = $this->readCsvFile($fichier);

        foreach ($prospections as $ArrayProspection){
            $prospection = $this->UpdateOrCreateInventaireTemp($ArrayProspection, $code_prospection);
            $this->em->persist($prospection);
        }

        $this->em->flush();

        $this->logger->info("Inventory data uploaded to Prospection Temp");
    }

//    public function importCSV(SymfonyStyle $io):void
//{
//    $io->title('Importation du fichier prospection');
//    $fichier = 'test-657c73efe0778.csv';
//    $prospections = $this->readCsvFile($fichier);
//
//    $io->progressStart(count($prospections));
//
//    //dd($prospections);
//    foreach ($prospections as $ArrayProspection){
//        $io->progressAdvance();
//        $prospection = $this->UpdateOrCreateInventaireTemp($ArrayProspection);
//        $this->em->persist($prospection);
//    }
//    $this->em->flush();
//
//    $io->progressFinish();
//
//    $io->success('Importation terminée');
//}

    public function readCsvFile(string $fichier): Reader
    {

        $csv = Reader::createFromPath($fichier, 'r+');
        //dd($csv);
        $csv->setHeaderOffset(0);

        return $csv;
    }

    public function UpdateOrCreateInventaireTemp(array $inventairetemp, FicheProspectionFc $prospection): ProspectionTemp
    {
        $prospectiontemp = new ProspectionTemp();
        //dd($prospection);
        try {

            $prospectiontemp->setNumero($inventairetemp['numero']);
            $prospectiontemp->setForet($inventairetemp['foret']);
            $prospectiontemp->setCodeEssence($inventairetemp['code_essence']);
            $prospectiontemp->setZoneH($inventairetemp['zone_h']);
            $prospectiontemp->setX($inventairetemp['x']);
            $prospectiontemp->setY($inventairetemp['y']);
            $prospectiontemp->setLng($inventairetemp['lng']);
            $prospectiontemp->setDm($inventairetemp['dm']);
            $prospectiontemp->setLac(false);
            if (strtoupper($inventairetemp['statut']) == "E"){
                $prospectiontemp->setLac(true);
                $prospectiontemp->setStatut("A EXPLOITER");
            } elseif (strtoupper($inventairetemp['statut']) == "P"){
                $prospectiontemp->setStatut("A PROTEGER");
            }elseif (strtoupper($inventairetemp['statut']) == "S"){
                $prospectiontemp->setStatut("SEMENCIER");
            } else {
                $prospectiontemp->setStatut("AUCUN");
            }


            $prospectiontemp->setCodeFichefc($prospection);

            $foret = $prospection->getCodeForet()->getNumeroForet();
            //dd($foret);

            $valide_essence = $this->isEssenceValide($inventairetemp['code_essence']);
            $valide_zone = $this->isZoneValide($inventairetemp['zone_h']);

            $motif = "";

            // Vérifie si la foret fourni dans le fichier et celle dans le formulaire upload sont conforme
            if ($foret != $inventairetemp['foret']){
                $prospectiontemp->setHasError(true);
                $motif = $motif . " | " .  "FORET NON CONFORME AU FICHIER FOURNI";
            }

            // Vérifie si la longueur et le diamètre sont raisonnables
            $lng = (int) $inventairetemp['lng'];
            $dm = (int) $inventairetemp['dm'];
            if ($lng <= 200 OR $lng > 3000){
                $motif = $motif . " | " .  "LA LONGUEUR DE L'ARBRE SEMBLE INCORRECTE (200 <= Lng < 3000 CM)";
                $prospectiontemp->setHasError(true);
            }
            if ($dm <= 20 OR $dm  > 250){
                $motif = $motif . " | " .  "LE DIAMETRE DE L'ARBRE SEMBLE INCORRECTE (20 <= DM <= 250 CM)";
                $prospectiontemp->setHasError(true);
            }
            // Vérifie si le code essence est présent en base
            if (!$valide_essence){
                $prospectiontemp->setHasError(true);
                $motif = $motif . " | " .  "CODE ESSENCE INCORRECT";
            }

            // Vérifie si la zone H est corecte
            if (!$valide_zone){
                $prospectiontemp->setHasError(true);
                $motif = $motif . " | " .  "ZONE HEMISPHERIQUE INCORRECTE";
            }

            // Vérifie si les coordonnées X et Y sont correctes
            $x = $inventairetemp['x'];
            $y = $inventairetemp['y'];

            if (strlen($x) != 6 or strlen($y) !=6){
                $prospectiontemp->setHasError(true);
                $motif = $motif . " | " .  "COORDONNEES CARTESIENNES INCORRECTES";
            }

            /*Vérifie si les coordonnées sont déja présentes en base*/
            /*Compteur*/
            $i = 0;

            if ($x & $y){
                //Fichier inventaire
                $recherche_inv= $this->registry->getRepository(InventaireForestier::class)->findBy(['x'=>$x, 'y'=>$y]);
                if ($recherche_inv){$i = $i + 1;}
                //Fichier CC
                $recherche_cc= $this->registry->getRepository(Lignepagecp::class)->findBy(['x_arbrecp'=>$x, 'y_arbrecp'=>$y]);
                if ($recherche_cc){$i = $i + 1;}
                //Fichier BCBGFH
                $recherche_brh= $this->registry->getRepository(Lignepagebrh::class)->findBy(['x_lignepagebrh'=>$x, 'y_lignepagebrh'=>$y]);
                if ($recherche_brh){$i = $i + 1;}
                //Fichier BCBP
                $recherche_bcbp= $this->registry->getRepository(Lignepagebcbp::class)->findBy(['x'=>$x, 'y'=>$y]);
                if ($recherche_bcbp){$i = $i + 1;}
                //Fichier BCBGFH-FC
                $recherche_bcbgfh= $this->registry->getRepository(Lignepagebcbgfh::class)->findBy(['x_lignepagebcbgfh'=>$x, 'y_lignepagebcbgfh'=>$y]);
                if ($recherche_bcbgfh){$i = $i + 1;}
                if ($i > 0){
                    $prospectiontemp->setHasError(true);
                    $motif = $motif . " | " .  "XY EXISTANTES DANS SNVLT";
                }

            }
            // Vérifie si la donnée est déja présente en base
            $essence = $this->registry->getRepository(Essence::class)->findOneBy(['numero_essence'=>$inventairetemp['code_essence']]);
            $zh = $this->registry->getRepository(ZoneHemispherique::class)->findOneBy(['zone'=>$inventairetemp['zone_h']]);
            $lng = $inventairetemp['lng'];
            $dm = $inventairetemp['dm'];

            if ($essence && $zh && $lng && $dm && $x & $y){
                $recherche_donnee = $this->registry->getRepository(InventaireForestier::class)->findBy([
                    'code_essence'=>$essence,
                    'zoneh'=>$zh,
                    'lng'=>$lng,
                    'dm'=>$dm,
                    'x'=>$x,
                    'y'=>$y
                ]);

                if ($recherche_donnee){
                    $prospectiontemp->setHasError(true);
                    $motif = $motif . " | " .  "DONNEE PRESENTE DANS FICHIER INVENTAIRE";
                }
            }

            $prospectiontemp->setMotifError($motif);

            //Calcul du cubage
            $prospectiontemp->setVolume($this->utils->calcul_volume($inventairetemp['lng'], $inventairetemp['dm']));
            $this->logger->info("Temp Inventaire enregistré");
            return $prospectiontemp;
        } catch (\Throwable $exception){
            $this->logger->error("Erreur Temp Inventaire : ". $exception->getMessage());
            return $prospectiontemp;
        }

    }

    public function isEssenceValide($code_essence):bool
    {
        $resultat = $this->registry->getRepository(Essence::class)->findOneBy(['numero_essence'=>$code_essence]);

        if($resultat){
            return  true;
        } else {
            return false;
        }
    }

    public function isZoneValide($zone):bool
    {
        $resultat = $this->registry->getRepository(ZoneHemispherique::class)->findOneBy(['zone'=>$zone]);

        if($resultat){
            return  true;
        } else {
            return false;
        }
    }
}