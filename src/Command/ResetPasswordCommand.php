<?php
namespace App\Command;
use App\Entity\User;
use App\Security\PasswordPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputArgument};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
#[AsCommand(name: 'app:password:reset',description: 'Réinitialiser un mot de passe depuis la console locale autorisée (sans modifier la 2FA).')]
final class ResetPasswordCommand extends Command
{
    public function __construct(private EntityManagerInterface $em,private UserPasswordHasherInterface $hasher,private PasswordPolicy $policy) { parent::__construct(); }
    protected function configure(): void { $this->addArgument('email',InputArgument::REQUIRED,'Email du compte existant'); }
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $io=new SymfonyStyle($input,$output);if (!$input->isInteractive()) { $io->error('Commande interactive obligatoire.');return Command::FAILURE; }
        $u=$this->em->getRepository(User::class)->findOneBy(['email'=>mb_strtolower(trim((string)$input->getArgument('email')))]);
        if (!$u) { $io->error('Compte introuvable.');return Command::FAILURE; }
        $pw=$io->askHidden('Nouveau mot de passe (8 caractères minimum)',function ($v) { $this->policy->validate((string)$v);return $v; });
        $confirmation=$io->askHidden('Confirmer le mot de passe');if (!hash_equals($pw,(string)$confirmation)) { $io->error('Confirmation différente.');return Command::FAILURE; }
        $u->setPassword($this->hasher->hashPassword($u,$pw));$this->em->flush();unset($pw,$confirmation);
        $io->success('Mot de passe modifié ; la préférence de double authentification est conservée.');return Command::SUCCESS;
    }
}
