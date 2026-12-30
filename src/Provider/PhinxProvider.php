<?php

namespace ByTIC\Migrations\Provider;

use ByTIC\Migrations\Migrator;
use Phinx\Config\Config;
use Phinx\Console\Command\AbstractCommand;
use Phinx\Console\PhinxApplication;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

class PhinxProvider implements ProviderInterface
{
    public function __construct(private Migrator $migrator)
    {
    }

    public function run(string $command, array $arguments, OutputInterface $output): int
    {
        $application = new PhinxApplication();
        $command = $application->find($command);
        $interactive = $arguments['--interactive'] ?? true;
        unset($arguments['--interactive']);
        $arguments['command'] = $command->getName();
        $customPath = $this->migrator->customConfigPath();
        if ($customPath !== null) {
            $arguments['--configuration'] = $customPath;
        } elseif ($command instanceof AbstractCommand) {
            // Given in memory: a file would leave the database password on disk
            $command->setConfig(new Config($this->migrator->getConfig()->toArray(), $this->migrator->configPath()));
        }
        $input = new ArrayInput($arguments);
        $input->setInteractive($interactive);

        return $command->run($input, $output);
    }
}
