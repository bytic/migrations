<?php

namespace ByTIC\Migrations\Provider;

use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Tools\Console\Command\GenerateCommand;
use Doctrine\Migrations\Tools\Console\Command\MigrateCommand;
use InvalidArgumentException;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\OutputInterface;

class DoctrineProvider implements ProviderInterface
{
    private array $config;

    public function __construct($config)
    {
        if (!is_array($config) || !isset($config['connection'], $config['migrations'])
            || !is_array($config['connection']) || !is_array($config['migrations'])
            || empty($config['migrations']['migrations_paths'])
            || !is_array($config['migrations']['migrations_paths'])) {
            throw new InvalidArgumentException('Doctrine requires connection and migrations configuration, including migrations_paths.');
        }
        $this->config = $config;
    }

    public function run(string $command, array $arguments, OutputInterface $output): int
    {
        if (!in_array($command, ['create', 'migrate'], true)) {
            throw new InvalidArgumentException(sprintf('Unsupported Doctrine migration command "%s".', $command));
        }

        $factory = DependencyFactory::fromConnection(
            new ConfigurationArray($this->config['migrations']),
            new ExistingConnection(DriverManager::getConnection($this->config['connection']))
        );
        $application = new Application();
        $doctrineCommand = $command === 'create' ? new GenerateCommand($factory) : new MigrateCommand($factory);
        if (method_exists($application, 'addCommand')) {
            $application->addCommand($doctrineCommand);
        } else {
            $application->add($doctrineCommand);
        }
        $interactive = $arguments['--interactive'] ?? true;
        unset($arguments['--interactive'], $arguments['command']);
        if ($command === 'create') {
            if (!empty($arguments['name'])) {
                throw new InvalidArgumentException('Doctrine generates versioned class names; omit the migration name.');
            }
            unset($arguments['name']);
        } else {
            $arguments['--allow-no-migration'] = true;
        }
        $input = new ArrayInput($arguments);
        $input->setInteractive($interactive);

        return $doctrineCommand->run($input, $output);
    }
}
