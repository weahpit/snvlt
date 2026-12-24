<?php

namespace App\Events\Administration;

use App\Entity\Administration\FicheProspectionFc;

class AddFicheProspectionFcEvent
{
    const ADD_FICHE_PROSPECTION_EVENT = 'app_inv_agroforet';

    public function __construct(private FicheProspectionFc $ficheProspection){}

    public function getFicheProspectionFc() : FicheProspectionFc
    {
        return $this->ficheProspection;
    }
}