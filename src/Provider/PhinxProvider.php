<?php

namespace ByTIC\Migrations\Provider;

use ByTIC\Migrations\Migrator;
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
        $arguments['--configuration'] = $this->migrator->getCachedConfigPath();
        $input = new ArrayInput($arguments);
        $input->setInteractive($interactive);

        return $command->run($input, $output);
    }
}
