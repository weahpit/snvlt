<?php

namespace App\Service;

use App\Entity\Administration\Notification;
use App\Entity\DemandeAutorisation\NouvelleDemande;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;
use Twig\Environment;

class NotificationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private MailerInterface $mailer,
        private Environment $twig,
        private LoggerInterface $logger
    ) {
    }

    public function createNotification(User $toUser, string $subject, string $description, ?string $emailTemplate = null, array $emailContext = []): void
    {
        // 1. In-app notification
        $notification = new Notification();
        $notification->setSujet($subject);
        $notification->setDescription($description);
        $notification->setToUser($toUser);
        $notification->setCreatedAt(new \DateTimeImmutable());
        $notification->setLu(false);
        // It might be useful to set fromUser and related entity if available
        // $notification->setFromUser($this->getUser());
        // $notification->setRelatedToEntity('NouvelleDemande');
        // $notification->setRelatedToId($demande->getId());
        $this->entityManager->persist($notification);
        // La notification interne est enregistrée même si l'envoi de l'e-mail échoue.
        $this->entityManager->flush();

        // 2. Email notification
        if ($emailTemplate) {
            try {
                $html = $this->twig->render($emailTemplate, $emailContext);

                $email = (new Email())
                    ->from(new Address('snvlt@system2is.com', 'SNVLT INFOS'))
                    ->to($toUser->getEmail())
                    ->subject($subject)
                    ->html($html);

                $this->mailer->send($email);
            } catch (\Throwable $e) {
                $this->logger->error('Échec de l\'envoi d\'un e-mail de notification SNVLT : ' . $e->getMessage(), [
                    'exception' => $e,
                    'template' => $emailTemplate,
                ]);
            }
        }
    }


    public function sendNotificationForStep(NouvelleDemande $demande, $detail, $currentUser): void
    {
        $usersToNotify = [];
        if ($detail->getTypeService() === 'DIRECTION' && $detail->getCodeDirection()) {
            $usersToNotify = $this->userRepository->findBy(['code_direction' => $detail->getCodeDirection()]);
        } elseif ($detail->getTypeService() === 'SERVICE' && $detail->getCodeService()) {
            $usersToNotify = $this->userRepository->findBy(['code_service' => $detail->getCodeService()]);
        }

        foreach ($usersToNotify as $user) {
            $notification = new Notification();
            $notification->setSujet('Nouvelle demande à traiter');
            $notification->setDescription('Une nouvelle demande de type "' . $demande->getTypeDemande()->getDesignation() . '" a été créée et nécessite votre attention.');
            $notification->setFromUser($currentUser->getUserIdentifier());
            $notification->setToUser($user);
            $notification->setCreatedAt(new \DateTimeImmutable());
            $notification->setLu(false);
            $notification->setRelatedToEntity('NouvelleDemande');
            $notification->setRelatedToId($demande->getId());
            $this->entityManager->persist($notification);
        }

        $this->entityManager->flush();
    }
}
