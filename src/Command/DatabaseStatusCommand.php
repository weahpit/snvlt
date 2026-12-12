<?php
namespace App\Command;
use App\Service\DatabaseReadiness;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
#[AsCommand(name: 'app:database:status', description: 'Diagnostic de la connexion PostgreSQL et des tables UUID SNVLT.')]
final class DatabaseStatusCommand extends Command
{
    public function __construct(private Connection $db, private DatabaseReadiness $readiness) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io=new SymfonyStyle($input,$output);
        try {
            $info=$this->db->fetchAssociative('SELECT current_database() AS database, current_schema() AS schema, current_user AS user');
            $io->definitionList(['Base'=>$info['database']],['Schéma'=>$info['schema']],['Utilisateur SQL'=>$info['user']],['search_path'=>$this->db->fetchOne('SHOW search_path')]);
            foreach (['app_user','auth_email_code','auth_guard','app_menu','system_group','group_permission','application_setting'] as $t) { $io->writeln($t.' : '.($this->db->fetchOne('SELECT to_regclass(:table)',['table'=>$t]) ?: 'ABSENTE')); }
            $status=$this->readiness->status(); $io->writeln('État du socle UUID : '.$status);
            if ($status!=='ready') { $io->warning('Vérifiez DATABASE_URL, puis doctrine:migrations:status et doctrine:migrations:migrate.'); return Command::FAILURE; }
            $io->success('Tables de sécurité et identifiants UUID présents.');return Command::SUCCESS;
        } catch (\Doctrine\DBAL\Exception $e) {
            $io->error('Connexion PostgreSQL indisponible. Vérifiez DATABASE_URL et les droits SQL.');return Command::FAILURE;
        }
    }
}
