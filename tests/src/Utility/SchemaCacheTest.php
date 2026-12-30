<?php

declare(strict_types=1);

namespace ByTIC\Migrations\Tests\Utility;

use ByTIC\Migrations\Console\MigrateCommand;
use ByTIC\Migrations\Migrator;
use ByTIC\Migrations\Tests\AbstractTest;
use Nip\Container\Container;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\Console\Tester\CommandTester;

class SchemaCacheTest extends AbstractTest
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_migrate_clears_the_stored_columns(): void
    {
        require TEST_FIXTURE_PATH . '/schema_cache.php';

        $folder = \Nip\Database\Metadata\Cache::$folder = sys_get_temp_dir() . '/' . uniqid('db-metadata');
        mkdir($folder);
        touch($folder . '/blog.posts.php');
        touch($folder . '/keep.txt');

        $migrator = \Mockery::mock(Migrator::class);
        $migrator->shouldReceive('migrate')->once()->andReturn(0);
        Container::getInstance()->set('migrations.migrator', $migrator);
        (new CommandTester(new MigrateCommand()))->execute([]);

        self::assertSame(1, \Nip\Records\Mapping\MappingManager::$cleared);
        self::assertFileDoesNotExist($folder . '/blog.posts.php');
        self::assertFileExists($folder . '/keep.txt');

        unlink($folder . '/keep.txt');
        rmdir($folder);
    }
}
