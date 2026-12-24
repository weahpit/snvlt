<?php

namespace App\Controller\Services;

use App\Entity\Admin\Exercice;
use App\Entity\Administration\DocStatsGen;
use App\Entity\Administration\Notification;
use App\Entity\DocStats\Entetes\Documentbcbgfh;
use App\Entity\DocStats\Entetes\Documentbcbp;
use App\Entity\DocStats\Entetes\Documentbrh;
use App\Entity\DocStats\Entetes\Documentbtgu;
use App\Entity\DocStats\Entetes\Documentcp;
use App\Entity\DocStats\Entetes\Documentlje;
use App\Entity\DocStats\Pages\Pagebcbgfh;
use App\Entity\DocStats\Pages\Pagebcbp;
use App\Entity\DocStats\Pages\Pagebrh;
use App\Entity\DocStats\Pages\Pagebtgu;
use App\Entity\DocStats\Pages\Pagecp;
use App\Entity\DocStats\Pages\Pagelje;
use App\Entity\References\Cantonnement;
use App\Entity\References\Ddef;
use App\Entity\References\Direction;
use App\Entity\References\Dr;
use App\Entity\References\Exploitant;
use App\Entity\References\Exportateur;
use App\Entity\References\Oi;
use App\Entity\References\PosteForestier;
use App\Entity\References\ServiceMinef;
use App\Entity\References\TypeDocumentStatistique;
use App\Entity\References\Usine;
use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Config\Definition\Exception\Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

class Saisies
{
    public function __construct(
        private ManagerRegistry $registry
    )
    {

    }

    public  function premierePageNonSaisie(int $id_doc, int $type_doc) : int
    {
        $last_numpage = 0;
        $first_numpage = 0;
        $i = 0;
        $trouve = false;
        if ($type_doc == 1){
            $doc = $this->registry->getRepository(Documentcp::class)->find($id_doc);
            if ($doc){

                // Recherche la dernière page saisie
                $pages = $this->registry->getRepository(Pagecp::class)->findBy(['code_doccp'=>$doc], ['id'=>'ASC']);
                foreach ($pages as $page){
                    //dd($page);
                    // Index de la page
                    $i = $i + 1;
                    if ($i == 1){ $first_numpage = $page->getId();}
                    //dd($this->getNbLignesSaisies($page->getId(), $type_doc));
                    if ($this->getNbLignesSaisies($page->getId(), $type_doc) == 0){

                        $previous_page = $this->registry->getRepository(Pagecp::class)->findOneBy(['id'=>$last_numpage -1, 'code_doccp'=>$doc]);
                        $last_numpage = $page->getId();
                        if ($i > 1 && $previous_page && !$previous_page->isSoumettre()){
                            $last_numpage =$last_numpage -1;
                        }
                        break;
                    } else {
                        $trouve = true;
                    }
                }
                if ($i == $doc->getTypeDocument()->getNbPages()){
                    $last_numpage = $first_numpage;
                }
            }
        }
        elseif ($type_doc == 2){
            $doc = $this->registry->getRepository(Documentbrh::class)->find($id_doc);
            if ($doc){

                // Recherche la dernière page saisie
                $pages = $this->registry->getRepository(Pagebrh::class)->findBy(['code_docbrh'=>$doc], ['id'=>'ASC']);
                foreach ($pages as $page){
                    //dd($page);
                    // Index de la page
                    $i = $i + 1;
                    if ($i == 1){ $first_numpage = $page->getId();}
                    //dd($this->getNbLignesSaisies($page->getId(), $type_doc));
                    if ($this->getNbLignesSaisies($page->getId(), $type_doc) == 0 or ($this->getNbLignesSaisies($page->getId(), $type_doc) < $page->getCodeDocbrh()->getTypeDocument()->getNbLignes() && !$page->isSoumettre())){

                        $previous_page = $this->registry->getRepository(Pagebrh::class)->findOneBy(['id'=>$last_numpage -1, 'code_docbrh'=>$doc]);
                        $last_numpage = $page->getId();
                        if ($i > 1 && $previous_page && !$previous_page->isSoumettre()){
                            $last_numpage =$last_numpage -1;
                        }
                        break;
                    } else {
                        $trouve = true;
                    }
                }
                if ($i == $doc->getTypeDocument()->getNbPages()){
                    $last_numpage = $first_numpage;
                }
            }
        }
        elseif ($type_doc == 3){
            $doc = $this->registry->getRepository(Documentbcbp::class)->find($id_doc);
            if ($doc){

                // Recherche la dernière page saisie
                $pages = $this->registry->getRepository(Pagebcbp::class)->findBy(['code_docbcbp'=>$doc], ['id'=>'ASC']);
                foreach ($pages as $page){
                    //dd($page);
                    // Index de la page
                    $i = $i + 1;
                    if ($i == 1){ $first_numpage = $page->getId();}
                    //dd($this->getNbLignesSaisies($page->getId(), $type_doc));
                    if ($this->getNbLignesSaisies($page->getId(), $type_doc) == 0){

                        $previous_page = $this->registry->getRepository(Pagebcbp::class)->findOneBy(['id'=>$last_numpage -1, 'code_docbcbp'=>$doc]);
                        $last_numpage = $page->getId();
                        if ($i > 1 && $previous_page && !$previous_page->isSoumettre()){
                            $last_numpage =$last_numpage -1;
                        }
                        break;
                    } else {
                        $trouve = true;
                    }
                }
                if ($i == $doc->getTypeDocument()->getNbPages()){
                    $last_numpage = $first_numpage;
                }
            }
        }
        elseif ($type_doc == 5){
            $doc = $this->registry->getRepository(Documentlje::class)->find($id_doc);
            if ($doc){

                // Recherche la dernière page saisie
                $pages = $this->registry->getRepository(Pagelje::class)->findBy(['code_doclje'=>$doc], ['id'=>'ASC']);
                foreach ($pages as $page){
                    //dd($page);
                    // Index de la page
                    $i = $i + 1;
                    if ($i == 1){ $first_numpage = $page->getId();}
                    //dd($this->getNbLignesSaisies($page->getId(), $type_doc));
                    if ($this->getNbLignesSaisies($page->getId(), $type_doc) == 0 or ($this->getNbLignesSaisies($page->getId(), $type_doc) < $page->getCodeDoclje()->getTypeDocument()->getNbLignes())){

                        $previous_page = $this->registry->getRepository(Pagelje::class)->findOneBy(['id'=>$last_numpage -1, 'code_doclje'=>$doc]);
                        $last_numpage = $page->getId();
                        if ($i > 1 && $previous_page){
                            $last_numpage =$last_numpage -1;
                        }
                        break;
                    } else {
                        $trouve = true;
                    }
                }
                if ($i == $doc->getTypeDocument()->getNbPages()){
                    $last_numpage = $first_numpage;
                }
            }
        }  
        elseif ($type_doc == 6){
            $doc = $this->registry->getRepository(Documentbtgu::class)->find($id_doc);
            if ($doc){

                // Recherche la dernière page saisie
                $pages = $this->registry->getRepository(Pagebtgu::class)->findBy(['code_docbtgu'=>$doc], ['id'=>'ASC']);
                foreach ($pages as $page){
                    //dd($page);
                    // Index de la page
                    $i = $i + 1;
                    if ($i == 1){ $first_numpage = $page->getId();}
                    //dd($this->getNbLignesSaisies($page->getId(), $type_doc));
                    if ($this->getNbLignesSaisies($page->getId(), $type_doc) == 0){

                        $previous_page = $this->registry->getRepository(Pagebtgu::class)->findOneBy(['id'=>$last_numpage -1, 'code_docbtgu'=>$doc]);
                        $last_numpage = $page->getId();
                        if ($i > 1 && $previous_page && !$previous_page->isSoumettre()){
                            $last_numpage =$last_numpage -1;
                        }
                        break;
                    } else {
                        $trouve = true;
                    }
                }
                if ($i == $doc->getTypeDocument()->getNbPages()){
                    $last_numpage = $first_numpage;
                }
            }
        }  
        elseif ($type_doc == 21){
            $doc = $this->registry->getRepository(Documentbcbgfh::class)->find($id_doc);
            if ($doc){

                // Recherche la dernière page saisie
                $pages = $this->registry->getRepository(Pagebcbgfh::class)->findBy(['code_docbcbgfh'=>$doc], ['id'=>'ASC']);
                foreach ($pages as $page){
                    //dd($page);
                    // Index de la page
                    $i = $i + 1;
                    if ($i == 1){ $first_numpage = $page->getId();}
                    //dd($this->getNbLignesSaisies($page->getId(), $type_doc));
                    if ($this->getNbLignesSaisies($page->getId(), $type_doc) == 0){

                        $previous_page = $this->registry->getRepository(Pagebcbgfh::class)->findOneBy(['id'=>$last_numpage -1, 'code_docbcbgfh'=>$doc]);
                        $last_numpage = $page->getId();
                        if ($i > 1 && $previous_page && !$previous_page->isSoumettre()){
                            $last_numpage =$last_numpage -1;
                        }
                        break;
                    } else {
                        $trouve = true;
                    }
                }
                if ($i == $doc->getTypeDocument()->getNbPages()){
                    $last_numpage = $first_numpage;
                }
            }
        }
        return $last_numpage;
    }

    public function getNbLignesSaisies(int $id_page, int $typedoc): int
    {
        $nb_lignes = 0;
        if ($typedoc == 1) {
            $page = $this->registry->getRepository(Pagecp::class)->find($id_page);
            if ($page) {
                $nb_lignes = $page->getLignepagecps()->count();
            }
        } elseif ($typedoc == 2) {
            $page = $this->registry->getRepository(Pagebrh::class)->find($id_page);
            if ($page) {
                $nb_lignes = $page->getLignepagebrhs()->count();
            }
        } elseif ($typedoc == 3) {
            $page =$this->registry->getRepository(Pagebcbp::class)->find($id_page);
            if ($page){
                $nb_lignes = $page->getLignepagebcbps()->count();
            }
        } elseif ($typedoc == 5) {
            $page =$this->registry->getRepository(Pagelje::class)->find($id_page);
            if ($page){
                $nb_lignes = $page->getLignepageljes()->count();
            }
        } elseif ($typedoc == 6) {
            $page =$this->registry->getRepository(Pagebtgu::class)->find($id_page);
            if ($page){
                $nb_lignes = $page->getLignepagebtgus()->count();
            }
        } elseif ($typedoc == 21) {
            $page =$this->registry->getRepository(Pagebcbgfh::class)->find($id_page);
            if ($page){
                $nb_lignes = $page->getLignepagebcbgfhs()->count();
            }
        }
            return $nb_lignes;
    }
    public function getNbLignesRestants(int $id_doc, int $typedoc): int
    {
        $nb_lignes_total = 0;
        $nb_lignes_restants = 0;
        if ($typedoc == 2) {
            $docbrh = $this->registry->getRepository(Documentbrh::class)->find($id_doc);

            if ($docbrh) {
                // Recupère le nombre de lignes total pour un document BRH
                $nb_lignes_total = $docbrh->getTypeDocument()->getNbPages() * $docbrh->getTypeDocument()->getNbLignes();
                // Recupère le nombre de lignes sasies pour le document
                $pagebrhs = $docbrh->getPagebrhs();
                $nb_lignes = 0;
                foreach ($pagebrhs as $page){
                    $nb_lignes = $nb_lignes + $page->getLignepagebrhs()->count();
                }
                // Calcul le nombre de lignes restantes
                $nb_lignes_restants = $nb_lignes_total - $nb_lignes;
            }
        } elseif ($typedoc == 5) {

            $doclje = $this->registry->getRepository(Documentlje::class)->find($id_doc);

            if ($doclje) {
                // Recupère le nombre de lignes total pour un document BRH
                $nb_lignes_total = $doclje->getTypeDocument()->getNbPages() * $doclje->getTypeDocument()->getNbLignes();
                // Recupère le nombre de lignes sasies pour le document
                $pageljes = $doclje->getPageljes();
                $nb_lignes = 0;
                foreach ($pageljes as $page){
                    $nb_lignes = $nb_lignes + $page->getLignepageljes()->count();
                }
                // Calcul le nombre de lignes restantes
                $nb_lignes_restants = $nb_lignes_total - $nb_lignes;
            }

        }
            return $nb_lignes_restants;
    }
}