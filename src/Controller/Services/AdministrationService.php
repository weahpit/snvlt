<?php

namespace App\Controller\Services;

use App\Entity\Admin\Exercice;
use App\Entity\Admin\LogSnvlt;
use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;
use phpDocumentor\Reflection\DocBlock\Description;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class AdministrationService
{
    public function __construct(private ManagerRegistry $registry, private RequestStack $request)
    {

    }
    //Renvoi l'exercice en cours
    public function getAnnee()
    {
        $exo = $this->request->getSession()->get("exercice");
        if ($exo){
            $exercice = $this->registry->getRepository(Exercice::class)->find($exo);
        } else {
            $exercice = $this->registry->getRepository(Exercice::class)->findOneBy(['cloture'=>false],['id'=>'DESC']);
        }

        return $exercice;
    }

    public function getAllExercices()
    {
        $exercices = $this->registry->getRepository(Exercice::class)->findBy([], ['annee'=>'DESC']);
        return $exercices;
    }
    public function is_rallonge()
    {
        $valeurs[] = array();

        $rallonge = $this->registry->getRepository(Exercice::class)->findOneBy(['rallonge'=>true], ['id'=>'DESC']);

        $aujourdhui = new  \DateTime();
        $isRallonge = false;
        $valeurs  = array(
            'is_rallonge'=>$isRallonge,
            'annee'=>0
        );

        if ($rallonge){

            if ($rallonge->getDateExpirationRallonge() >= $aujourdhui){
                $isRallonge = true;
                $valeurs = array(
                    'is_rallonge'=>$isRallonge,
                    'annee'=>$rallonge->getAnnee()
                );
            }
        }
        //dd($valeurs);
        return $valeurs;
    }
    //Ajoute l'action utilisateur dans le fichier log
    public function save_action(
        User $user,
        string $table_concernee,
        string $action,
        \DateTimeImmutable $created_at,
        string $description
    )
    {
        $logsnvlt = new LogSnvlt();

        $logsnvlt->setAction($action);
        $logsnvlt->setTableConceree($table_concernee);
        $logsnvlt->setCreatedBy($user);
        $logsnvlt->setCreatedAt($created_at);
        $logsnvlt->setDescription($description);
        $logsnvlt->setIp($this->getUserIP());

        $this->registry->getManager()->persist($logsnvlt);
        $this->registry->getManager()->flush();
    }

    function getUserIP() {
        if ($this->isConnected()){
            $ipKeys = [
                'HTTP_CLIENT_IP',
                'HTTP_X_FORWARDED_FOR',
                'REMOTE_ADDR'
            ];

            foreach ($ipKeys as $key) {
                if (!empty($_SERVER[$key])) {
                    return $_SERVER[$key];
                }
            }
            return 'IP inconnue';
        } else {
            return "";
        }
    }

    function isConnected() {
        $connected = @fsockopen("www.google.com", 80);
        if ($connected) {
            fclose($connected);
            return true;
        } else {
            return false;
        }
    }
}
