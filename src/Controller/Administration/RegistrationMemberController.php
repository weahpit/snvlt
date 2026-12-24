<?php

namespace App\Controller\Administration;

use App\Controller\Services\SendSMS;
use App\Controller\Services\Utils;
use App\Entity\Groupe;
use App\Entity\References\Exploitant;
use App\Entity\References\Exportateur;
use App\Entity\References\Usine;
use App\Entity\User;
use App\Form\Administration\RegisterMemberFormType;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Notifier\Notifier;
use Symfony\Component\Notifier\TexterInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class RegistrationMemberController extends AbstractController
{
    private $util;
    private $sendsms;
    private $translator;
    public function __construct(Utils $utils, SendSMS $sendSMS, TranslatorInterface $translator)
    {
        $this->util = $utils;
        $this->sendsms = $sendSMS;
        $this->translator = $translator;
    }

    #[Route('/snvlt/registration/new-member', name: 'app_snvlt_register')]
    public function index(UserPasswordHasherInterface $userPasswordHasher, ManagerRegistry  $entityManager,UserRepository $userRepository, Request $request, User $user = null): Response
    {
        $Member = new User();
        $Responsable = new User();

        $date_creation = new \DateTimeImmutable();

        $form = $this->createForm(RegisterMemberFormType::class, $Member);
        $emailResponsable = "";

        $form->handleRequest($request);

        if ( $form->isSubmitted() && $form->isValid() ){


            $Member->setCreatedAt($date_creation);
           // dd($form->get('code_operateur')->getViewData());
            $codeOperateur = (string) $form->get('code_operateur')->getViewData();
            $codeStructure = match ($codeOperateur) {
                '2' => $form->get('codeexploitant')->getViewData(),
                '3' => $form->get('codeindustriel')->getViewData(),
                '4' => $form->get('code_exportateur')->getViewData(),
                default => null,
            };
            $emailResponsable = $this->util->getEmailResponsableStructure($entityManager, $codeOperateur, $codeStructure);

            // Retrouver le responsable de la structure
            $Responsable = $emailResponsable
                ? $userRepository->findOneBy(['email' => $emailResponsable])
                : null;

            // Affecter les valeurs de base à l'entité User
            $Member->setCreatedAt($date_creation);
            $Member->setCodeGroupe($entityManager->getRepository(Groupe::class)->find(0));
            $Member->setActif(false);
            $Member->setIsVerified(false);
            $Member->setIsResponsable(false);

            $Member->setPassword(
                $userPasswordHasher->hashPassword(
                    $Member,
                    $form->get('mobile')->getData()
                )
            );

            // Enregistrement avant l'envoi des notifications pour ne pas perdre la demande
            $entityManager->getManager()->persist($Member);
            $entityManager->getManager()->flush();

            $sujet = $this->translator->trans("SNVLT membership application");
            $salutationDemandeur = $this->translator->trans("Hi") . " " . $form->get('nom_utilisateur')->getViewData();
            $descriptionDemandeur = $salutationDemandeur . " " . $this->translator->trans("Your registration has just been taken into account. You will receive a validation email from your administrator. Cheers!");

            $currentUser = $this->getUser();
            $fromUserId = $currentUser ? $currentUser->getId() : null;

            // Notification et e-mail au responsable de la structure
            if ($Responsable) {
                $salutationResponsable = $this->translator->trans("Hi") . " " . $Responsable->getPrenomsUtilisateur() . " " . $Responsable->getNomUtilisateur() . " \n\n";
                $descriptionResponsable = $salutationResponsable . " " . $this->translator->trans("You have a new membership application for SNVLT. Please log in at " . $request->getSchemeAndHttpHost() . $this->generateUrl('app_login') . " \n\n") . $this->translator->trans("Cheers!");

                $this->util->envoiNotification(
                    $entityManager,
                    $sujet,
                    $descriptionResponsable,
                    $Responsable,
                    $fromUserId,
                    "app_administration_validation_adhesion",
                    "PROFILE",
                    $fromUserId
                );

                $this->util->sendEmail($emailResponsable, $sujet, $descriptionResponsable);
            }

            // Notification e-mail au demandeur
            $this->util->sendEmail($form->get('email')->getData(), $sujet, $descriptionDemandeur);

            return $this->redirectToRoute("app_login");
        } else {
            return $this->render('registration/registerMember.html.twig',[
                'form' =>$form->createView()
            ]);
        }
    }
}
