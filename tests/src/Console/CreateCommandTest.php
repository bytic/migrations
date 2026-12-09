<?php

namespace ByTIC\Migrations\Tests\Console;

use ByTIC\Migrations\Console\CreateCommand;
use ByTIC\Migrations\Migrator;
use ByTIC\Migrations\Tests\AbstractTest;
use Nip\Container\Container;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

class CreateCommandTest extends AbstractTest
{
    public function test_handle()
    {
        $migrator = \Mockery::mock(Migrator::class);
        $migrator->shouldReceive('create')
            ->once()
            ->with(\Mockery::on(function ($arguments) {
                return $arguments['name'] === 'CreateUsers';
            }), \Mockery::type(OutputInterface::class))
            ->andReturn(0);

        Container::getInstance()->set('migrations.migrator', $migrator);

        $command = new CreateCommand();
        self::assertSame('migrations:create', $command->getName());

        $commandTester = new CommandTester($command);
        $commandTester->execute(['name' => 'CreateUsers']);

        self::assertSame(0, $commandTester->getStatusCode());
    }
}
