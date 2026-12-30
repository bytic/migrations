<?php

declare(strict_types=1);

namespace ByTIC\Migrations\Console;

use ByTIC\Console\Command;
use ByTIC\Migrations\Utility\SchemaCache;
use Exception;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class MigrateCommand
 * @package ByTIC\Migrations\Console
 */
class MigrateCommand extends Command
{
    protected function configure(): void
    {
        parent::configure();
        $this->setName('migrations:migrate');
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
        try {
            return $migrator->migrate($arguments, $output);
        } finally {
            // Also after a failure, because the migrations before it have run
            SchemaCache::clear();
        }
    }
}
