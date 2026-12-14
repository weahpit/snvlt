<?php
namespace App\Command;
use App\Service\ConfigurationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
#[AsCommand(name:'app:configure',description:'Initialiser sans écrasement les profils, menus et premier exercice.')]
final class ConfigureCommand extends Command {
 public function __construct(private ConfigurationService $config){parent::__construct();}
 protected function configure(): void {$this->addOption('year',null,InputOption::VALUE_REQUIRED,'Premier exercice',(string)date('Y'));}
 protected function execute(InputInterface $input,OutputInterface $output): int {$io=new SymfonyStyle($input,$output);try{$this->config->configure((int)$input->getOption('year'));$io->success('Configuration ajoutée sans modifier les permissions existantes.');return Command::SUCCESS;}catch(\Throwable $e){$io->error('Configuration impossible. Vérifiez les migrations et l’année. Détail : '.$e->getMessage());return Command::FAILURE;}}
}
