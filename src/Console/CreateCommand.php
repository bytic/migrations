<?php

declare(strict_types=1);

namespace ByTIC\Migrations\Console;

use ByTIC\Console\Command;
use Exception;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class CreateCommand
 * @package ByTIC\Migrations\Console
 */
class CreateCommand extends Command
{
    protected function configure(): void
    {
        parent::configure();
        $this->setName('migrations:create');

        $this->setDescription('Create a new migration')
            ->addArgument('name', InputArgument::OPTIONAL, 'Phinx class name (omit for Doctrine)')
            ->setHelp(
                sprintf(
                    '%sCreates a new database migration%s',
                    PHP_EOL,
                    PHP_EOL
                )
            );
    }

    /**
     * @inheritDoc
     * @noinspection PhpMissingParentCallCommonInspection
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $migrator = migrator();
        $arguments = $input->getArguments();
        if (!$input->isInteractive()) {
            $arguments['--interactive'] = false;
        }
        return $migrator->create($arguments, $output);
    }
}
