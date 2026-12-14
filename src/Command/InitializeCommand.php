<?php
namespace App\Command;
use App\Entity\User;
use App\Service\DatabaseReadiness;
use App\Security\PasswordPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
#[AsCommand(name: 'app:install', description: 'Créer le premier Super Admin si la base ne contient aucun utilisateur.')]
final class InitializeCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher, private PasswordPolicy $policy, private DatabaseReadiness $readiness, private \App\Service\ConfigurationService $config) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io=new SymfonyStyle($input,$output);
        if ($this->readiness->status()!=='ready') { $io->error('Schéma absent, ancien ou indisponible. Vérifiez DATABASE_URL puis exécutez doctrine:migrations:migrate avant app:install.'); return Command::FAILURE; }
        if (!$input->isInteractive()) { $io->error('Installation interactive obligatoire.'); return Command::FAILURE; }
        if ($this->em->getRepository(User::class)->count([])>0) { $io->warning('Installation fermée : au moins un utilisateur existe déjà.'); return Command::FAILURE; }
        $email=$io->ask('Email du Super Admin', null, function ($v) {
            $v=mb_strtolower(trim((string)$v));
            if (mb_strlen($v)>180 || !filter_var($v,FILTER_VALIDATE_EMAIL)) { throw new \RuntimeException('Email invalide.'); } return $v;
        });
        $name=$io->ask('Nom affiché',null,function ($v) { $v=trim((string)$v); if ($v==='' || mb_strlen($v)>100) { throw new \RuntimeException('Nom requis (100 caractères maximum).'); } return $v; });
        $password=$io->askHidden('Mot de passe (8 caractères minimum)',function ($v) { $this->policy->validate((string)$v); return $v; });
        $confirm=$io->askHidden('Confirmez le mot de passe');
        if (!hash_equals($password,(string)$confirm)) { $io->error('Confirmation différente.'); return Command::FAILURE; }
        $db=$this->em->getConnection();
        $db->beginTransaction();
        try {
            $db->executeQuery('SELECT pg_advisory_xact_lock(9374201)')->fetchOne();
            if ($this->em->getRepository(User::class)->count([])>0) { $db->rollBack(); $io->error('Installation déjà réalisée.'); return Command::FAILURE; }
            $u=(new User())->setEmail($email)->setDisplayName($name)->setRoles(['ROLE_SUPER_ADMIN'])->setOperatorKey('MINEF')->setStructureName('Administration centrale');
            $u->setPassword($this->hasher->hashPassword($u,$password)); $this->em->persist($u); $this->em->flush();$oid=\Symfony\Component\Uid\Uuid::v7()->toRfc4122();$db->executeStatement("INSERT INTO snvlt_organization(id,name,operator_key) VALUES(:id,'Administration centrale','MINEF') ON CONFLICT(name,operator_key) DO NOTHING",['id'=>$oid]);$oid=$db->fetchOne("SELECT id FROM snvlt_organization WHERE name='Administration centrale' AND operator_key='MINEF'");$u->setOrganizationId($oid);$this->em->flush(); $db->commit();
        } catch (\Throwable $e) { if ($db->isTransactionActive()) { $db->rollBack(); } throw $e; }
        $this->config->configure((int)date('Y'));unset($password,$confirm); $io->success('Super Admin créé. Connectez-vous et activez la double authentification par email.'); return Command::SUCCESS;
    }
}
