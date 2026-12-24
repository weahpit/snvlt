<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Question\ConfirmationQuestion;

#[AsCommand(
    name: 'snvlt:2fa:disable',
    description: 'Desactive la double authentification (2FA) pour un utilisateur (depannage administrateur)'
)]
class TwoFactorDisableCommand extends Command
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Adresse email de l\'utilisateur')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Ne pas demander de confirmation');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = trim((string) $input->getArgument('email'));

        /** @var User|null $user */
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if (!$user) {
            // Tentative insensible a la casse.
            $user = $this->entityManager->getRepository(User::class)
                ->createQueryBuilder('u')
                ->where('LOWER(u.email) = LOWER(:email)')
                ->setParameter('email', $email)
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();
        }

        if (!$user) {
            $io->error(sprintf('Aucun utilisateur trouve pour l\'adresse %s.', $email));

            return Command::FAILURE;
        }

        if (!$user->isTwoFactorEnabled() && $user->getTwoFactorSecret() === null) {
            $io->info(sprintf('La double authentification n\'est pas active pour %s.', $user->getEmail()));

            return Command::SUCCESS;
        }

        if (!$input->getOption('force')) {
            $confirmed = $io->askQuestion(new ConfirmationQuestion(
                sprintf('Desactiver la 2FA pour %s ? (oui/non) ', $user->getEmail()),
                false
            ));
            if (!$confirmed) {
                $io->warning('Operation annulee.');

                return Command::SUCCESS;
            }
        }

        $user->setTwoFactorEnabled(false);
        $user->setTwoFactorSecret(null);
        $user->setTwoFactorBackupCodes(null);
        $user->setTwoFactorConfirmedAt(null);
        $user->setTwoFactorLastStep(null);
        $this->entityManager->flush();

        $io->success(sprintf('La double authentification a ete desactivee pour %s.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
