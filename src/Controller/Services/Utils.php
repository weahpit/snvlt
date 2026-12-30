<?php

namespace App\Controller\Services;

use App\Entity\Admin\Exercice;
use App\Entity\Admin\Coupon;
use App\Entity\Administration\DocStatsGen;
use App\Entity\Administration\Notification;
use App\Entity\Autorisation\Attribution;
use App\Entity\Autorisation\Reprise;
use App\Entity\DocStats\Entetes\Documentbrh;
use App\Entity\DocStats\Pages\Pagebrh;
use App\Entity\DocStats\Saisie\Lignepagebrh;
use App\Entity\References\Cantonnement;
use App\Entity\References\Ddef;
use App\Entity\References\Direction;
use App\Entity\References\Dr;
use App\Entity\References\Exploitant;
use App\Entity\References\Exportateur;
use App\Entity\References\Foret;
use App\Entity\References\Oi;
use App\Entity\References\PosteForestier;
use App\Entity\References\ServiceMinef;
use App\Entity\References\TypeDocumentStatistique;
use App\Entity\References\Usine;
use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;
use phpDocumentor\Reflection\Types\This;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Config\Definition\Exception\Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Psr\Log\LoggerInterface;

class Utils
{
    public function __construct(
        private MailerInterface $mailer,
        private ManagerRegistry $rm,
        private UrlGeneratorInterface $router,
        private LoggerInterface $logger
    )
    {

    }

    public  function uniqidReal($lenght) {
        // uniqid gives 13 chars, but you could adjust it to your needs.
        if (function_exists("random_bytes")) {
            $bytes = random_bytes(ceil($lenght / 2));
        } elseif (function_exists("openssl_random_pseudo_bytes")) {
            $bytes = openssl_random_pseudo_bytes(ceil($lenght / 2));
        } else {
            throw new Exception("no cryptographically secure random function available");
        }
        return substr(bin2hex($bytes), 0, $lenght);
    }

    public function envoiNotification(
        ManagerRegistry $registry,
                        $sujet,
                        $description,
        //Envoi à
        User $user,
                        $from_user,
                        $reference,
                        $relatedToEntity,
                        $relatedToId
    ):void
    {


        $notification = new Notification();

        $created_at = new \DateTimeImmutable();
        $notification->setCreatedAt($created_at);
        $notification->setCreatedBy($from_user);
        $notification->setLu(false);
        $notification->setSujet($sujet);
        $notification->setDescription($description);
        $notification->setToUser($user);
        $notification->setFromUser($from_user);
        $notification->setReference($reference);
        $notification->setRelatedToEntity($relatedToEntity);
        $notification->setRelatedToId($relatedToId);


        $registry->getManager()->persist($notification);
        $registry->getManager()->flush();

    }

    public function MajRespoExploitant(ManagerRegistry $registry, $id_exploitant, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $exploitant = $registry->getRepository(Exploitant::class)->find($id_exploitant);
        $exploitant->setPersonneRessource($reponsable);
        $exploitant->setEmailPersonneRessource($email_responsable);
        $exploitant->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $exploitant->setUpdatedAt($dateMAJ);
        $exploitant->setUpdatedBy($updated_by);

        $registry->getManager()->persist($exploitant);
        $registry->getManager()->flush();
    }

    public function MajRespoIndustriel(ManagerRegistry $registry, $id_usine, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $industriel = $registry->getRepository(Usine::class)->find($id_usine);
        $industriel->setPersonneRessource($reponsable);
        $industriel->setEmailPersonneRessource($email_responsable);
        $industriel->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $industriel->setUpdatedAt($dateMAJ);
        $industriel->setUpdatedBy($updated_by);

        $registry->getManager()->persist($industriel);
        $registry->getManager()->flush();
    }

    public function MajRespoExportateur(ManagerRegistry $registry, $id_exportateur, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $exportateur = $registry->getRepository(Exportateur::class)->find($id_exportateur);
        $exportateur->setPersonneRessource($reponsable);
        $exportateur->setEmailPersonneRessource($email_responsable);
        $exportateur->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $exportateur->setUpdatedAt($dateMAJ);
        $exportateur->setUpdatedBy($updated_by);

        $registry->getManager()->persist($exportateur);
        $registry->getManager()->flush();
    }

    public function MajRespoServiceMinef(ManagerRegistry $registry, $id_service, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $servMinef = $registry->getRepository(ServiceMinef::class)->find($id_service);
        $servMinef->setPersonneRessource($reponsable);
        $servMinef->setEmailPersonneRessource($email_responsable);
        $servMinef->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $servMinef->setUpdatedAt($dateMAJ);
        $servMinef->setUpdatedBy($updated_by);

        $registry->getManager()->persist($servMinef);
        $registry->getManager()->flush();
    }

    public function MajRespoDirectionMinef(ManagerRegistry $registry, $id_direction, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $dirMinef = $registry->getRepository(Direction::class)->find($id_direction);

        $dirMinef->setPersonneRessource($reponsable);
        $dirMinef->setEmailPersonneRessource($email_responsable);
        $dirMinef->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $dirMinef->setUpdatedAt($dateMAJ);
        $dirMinef->setUpdatedBy($updated_by);

        $registry->getManager()->persist($dirMinef);
        $registry->getManager()->flush();
    }

    public function MajRespoDr(ManagerRegistry $registry, $id_dr, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $dr = $registry->getRepository(Dr::class)->find($id_dr);

        $dr->setPersonneRessource($reponsable);
        $dr->setEmailPersonneRessource($email_responsable);
        $dr->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $dr->setUpdatedAt($dateMAJ);
        $dr->setUpdatedBy($updated_by);

        $registry->getManager()->persist($dr);
        $registry->getManager()->flush();
    }

    public function MajRespoCef(ManagerRegistry $registry, $id_cef, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $cef = $registry->getRepository(Cantonnement::class)->find($id_cef);

        $cef->setPersonneRessource($reponsable);
        $cef->setEmailPersonneRessource($email_responsable);
        $cef->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $cef->setUpdatedAt($dateMAJ);
        $cef->setUpdatedBy($updated_by);

        $registry->getManager()->persist($cef);
        $registry->getManager()->flush();
    }
    public function MajRespoDdef(ManagerRegistry $registry, $id_ddef, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $ddef = $registry->getRepository(Ddef::class)->find($id_ddef);

        $ddef->setPersonneRessource($reponsable);
        $ddef->setEmailPersonneRessource($email_responsable);
        $ddef->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $ddef->setUpdatedAt($dateMAJ);
        $ddef->setUpdatedBy($updated_by);

        $registry->getManager()->persist($ddef);
        $registry->getManager()->flush();
    }

    public function MajRespoPf(ManagerRegistry $registry, $id_pf, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $pf = $registry->getRepository(PosteForestier::class)->find($id_pf);

        $pf->setPersonneRessource($reponsable);
        $pf->setEmailPersonneRessource($email_responsable);
        $pf->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $pf->setUpdatedAt($dateMAJ);
        $pf->setUpdatedBy($updated_by);

        $registry->getManager()->persist($pf);
        $registry->getManager()->flush();
    }

    public function MajRespoOi(ManagerRegistry $registry, $id_oi, $reponsable, $email_responsable, $contact_responsable, $updated_by){
        $oi = $registry->getRepository(Oi::class)->find($id_oi);

        $oi->setPersonneRessource($reponsable);
        $oi->setEmailPersonneRessource($email_responsable);
        $oi->setMobilePersonneRessource($contact_responsable);

        $dateMAJ = new \DateTimeImmutable();

        $oi->setUpdatedAt($dateMAJ);
        $oi->setUpdatedBy($updated_by);

        $registry->getManager()->persist($oi);
        $registry->getManager()->flush();
    }


    /**
     * Envoi centralisé et sécurisé des messages SNVLT.
     * Une erreur SMTP est journalisée sans interrompre la page en cours.
     */
    public function sendMessage(RawMessage $message): bool
    {
        try {
            $this->mailer->send($message);
            return true;
        } catch (\Throwable $e) {
            $this->logger->error('Échec de l\'envoi d\'un e-mail SNVLT : ' . $e->getMessage(), [
                'exception' => $e,
            ]);
            return false;
        }
    }

    private function logMailFailure(\Throwable $e): void
    {
        $this->logger->error('Impossible de préparer un e-mail SNVLT : ' . $e->getMessage(), [
            'exception' => $e,
        ]);
    }

    public function sendEmail($to, $subject, $message): bool
    {
        if (!$to || !trim((string) $to)) {
            $this->logger->warning('E-mail SNVLT non envoyé : destinataire vide.');
            return false;
        }

        try {
            $email = (new Email())
                ->from(new Address('snvlt@system2is.com', 'SNVLT INFOS'))
                ->to($to)
                ->subject((string) $subject)
                ->html((string) $message);

            return $this->sendMessage($email);
        } catch (\Throwable $e) {
            $this->logMailFailure($e);
            return false;
        }
    }

    /**
     * Envoi d'un e-mail construit depuis un template Twig et un tableau de contexte.
     * Point d'entrée unique pour les contrôleurs qui envoient des e-mails templatés.
     */
    public function sendTemplatedMessage($to, $subject, string $template, array $context = []): bool
    {
        if (!$to || !trim((string) $to)) {
            $this->logger->warning('E-mail templaté SNVLT non envoyé : destinataire vide.');
            return false;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address('snvlt@system2is.com', 'SNVLT INFOS'))
                ->to($to)
                ->subject((string) $subject)
                ->htmlTemplate($template)
                ->context($context);

            return $this->sendMessage($email);
        } catch (\Throwable $e) {
            $this->logMailFailure($e);
            return false;
        }
    }

    /**
     * Retourne l'e-mail du responsable d'une structure selon le code opérateur.
     */
    public function getEmailResponsableStructure(ManagerRegistry $registry, $codeOperateur, $codeStructure): ?string
    {
        if (!$codeOperateur || !$codeStructure) {
            return null;
        }

        $classe = match ((string) $codeOperateur) {
            '2' => Exploitant::class,
            '3' => Usine::class,
            '4' => Exportateur::class,
            '5' => Dr::class,
            '6' => Ddef::class,
            '7' => Cantonnement::class,
            '10' => PosteForestier::class,
            default => null,
        };

        if ($classe === null) {
            return null;
        }

        $structure = $registry->getRepository($classe)->find($codeStructure);

        return $structure ? $structure->getEmailPersonneRessource() : null;
    }

    public function sendTemplatedEmail($to, $subject, $url_template, $message): bool
    {
        if (!$to || !trim((string) $to)) {
            $this->logger->warning('E-mail templaté SNVLT non envoyé : destinataire vide.');
            return false;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address('snvlt@system2is.com', 'SNVLT INFOS'))
                ->to($to)
                ->subject((string) $subject)
                ->htmlTemplate($url_template)
                ->context([
                    'recipiendaire' => $to,
                    'message' => $message,
                ]);

            return $this->sendMessage($email);
        } catch (\Throwable $e) {
            $this->logMailFailure($e);
            return false;
        }
    }

    public function sendExploitationTemplatedEmail($to, $subject, $url_template, $foret, $exp, $doc, $message): bool
    {
        if (!$to || !trim((string) $to)) {
            $this->logger->warning('E-mail exploitation SNVLT non envoyé : destinataire vide.');
            return false;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address('snvlt@system2is.com', 'SNVLT INFOS'))
                ->to($to)
                ->subject((string) $subject)
                ->htmlTemplate($url_template)
                ->context([
                    'recipiendaire' => $to,
                    'foret' => $foret,
                    'exp' => $exp, // Exploitant
                    'doc' => $doc,
                    'message' => $message,
                ]);

            return $this->sendMessage($email);
        } catch (\Throwable $e) {
            $this->logMailFailure($e);
            return false;
        }
    }

    public function getDocsRestants(TypeDocumentStatistique $id_type_docs){
        $i = 0;
        if($id_type_docs){
            $liste_documents = $this->rm->getRepository(DocStatsGen::class)->findBy(['attribue'=>false, 'docname'=>$id_type_docs]);
            foreach ($liste_documents as $doc){
                $i = $i + 1;
            }
            return $i;
        } else {
            return $i;
        }
    }

    public function getStateStock(TypeDocumentStatistique $type_docs){
        $i = 0;
        if($type_docs){
            $liste_documents = $this->rm->getRepository(DocStatsGen::class)->findBy(['attribue'=>false, 'docname'=>$type_docs]);
            foreach ($liste_documents as $doc){
                $i = $i + 1;
            }
            if($i < $type_docs->getStockAlert() + 1){
                return true;
            } else {
                return false;
            }

        } else {
            return false;
        }
    }

    function calcul_volume($longueur, $diametre): float
    {
        $volume =round($longueur * $diametre * $diametre * 7854 / 10000000000 , 3) ;
        return $volume;
    }
    function getExo(Request $request): Exercice
    {
        $exo = $request->getSession()->get("exercice");

        $exercice = $this->rm->getRepository(Exercice::class)->find($exo);
        return $exercice;
    }
    function removeSpecialCharacters($value): string
    {
        if ($value){
            $valeur = str_replace("'", "", $value);
            $valeur = str_replace("/", "-", $valeur);
            $valeur = str_replace("%", "", $valeur);
            return $valeur;
        } else {
            return "";
        }
    }


    public function generateTokenLink(Coupon $coupon): string
    {
        if ($coupon){
        $code = $coupon->getCodeCoupon(); // ou autre identifiant
        $expires = time() + $coupon->getNbJours() * 24 * 3600 ; // expire dans 1h
        $secret = 's3cr3tK3y_!@#2025';

        $signature = hash_hmac('sha256', $code . $expires, $secret);

        $link = $this->router->generate('get_coupon_access', [
            'code' => $code,
            'expires' => $expires,
            'sig' => $signature,
        ], UrlGeneratorInterface::ABSOLUTE_URL);
            return $link;
        } else {
            return false;
        }

    }

    function addTrueDocbrh($id_doc): bool
    {
        $isFini = false;
        $docbrh = $this->rm->getRepository(Documentbrh::class)->find($id_doc);
        if ($docbrh){
            $pages = $this->rm->getRepository(Pagebrh::class)->findBy(
                ['code_docbrh'=>$docbrh]
            );
            foreach ($pages as $page){
                $lignes = $this->rm->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh'=>$page]);
                if ($lignes){
                    $isFini = true;
                    $docbrh->setFini(true);
                    $this->rm->getManager()->persist($docbrh);
                    $this->rm->getManager()->flush();
                }
            }
        }
        return $isFini;
    }
    function AlerteSousdiametreEnvoiEmail($email, $titre, $foret, $exp, $doc, $dm_minima, $dm_exploite): bool
    {
        $this->sendExploitationTemplatedEmail(
            $email,
            $titre,
            "emails/email_volume_cc.html.twig",
            $foret,
            $exp,
            $doc,
            "Vous avez une alerte Sous-diamètre   [ Diamètre minima => " . $dm_minima . "  -  Diamètre exploité => " . $dm_exploite . " ]"
        );
        return true;
    }

    function AlerteQuotaEnvoiEmail($email, $titre, $foret, $exp, $doc, $quota, $cubage): bool
    {
        $this->sendExploitationTemplatedEmail(
            $email,
            $titre,
            "emails/email_volume_cc.html.twig",
            $foret,
            $exp,
            $doc,
            "Vous avez une alerte de dépassement de quota   [ Quota superfice => " . $quota . "  -  Volume exploité => " . $cubage . " ]"
        );
        return true;
    }

    function getCubageTotalPef(Foret $foret): float
    {
        $cubage = 0;
        $attributions = $this->rm->getRepository(Attribution::class)->findBy(['code_foret'=>$foret]);
        foreach ($attributions as $attribution){
            $reprises = $this->rm->getRepository(Reprise::class)->findBy(['code_attribution'=>$attribution]);
            foreach ($reprises as $reprise){
                $docbrhs = $this->rm->getRepository(Documentbrh::class)->findBy(['code_reprise'=>$reprise]);
                    foreach ($docbrhs as $docbrh){
                        $pagedocbrhs = $this->rm->getRepository(Pagebrh::class)->findBy(['code_docbrh'=>$docbrh]);
                        foreach ($pagedocbrhs as $pagedocbrh){
                            $lignes = $this->rm->getRepository(Lignepagebrh::class)->findBy(['code_pagebrh'=>$pagedocbrh]);
                            foreach ($lignes as $ligne){
                                $cubage = $cubage + $ligne->getCubageLignepagebrh();
                            }
                        }
                    }
                }
        }
        return round($cubage, 3);
    }

}
