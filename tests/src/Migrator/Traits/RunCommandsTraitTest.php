<?php

namespace ByTIC\Migrations\Tests\Migrator\Traits;

use ByTIC\Migrations\Migrator;
use ByTIC\Migrations\Tests\AbstractTest;
use ByTIC\Migrations\Utility\Helper;
use Mockery\Mock;
use Symfony\Component\Process\Process;

/**
 * Class RunCommandsTraitTest
 * @package ByTIC\Migrations\Tests\Migrator\Traits
 */
class RunCommandsTraitTest extends AbstractTest
{
    public function test_migrate()
    {
        /** @var Migrator|Mock $migrator */
        $migrator = \Mockery::mock(Migrator::class)->shouldAllowMockingProtectedMethods()->makePartial();
        $migrator->shouldReceive('runCommand')->with('migrate', [], null)->once()->andReturn(true);

        self::assertSame(true, $migrator->migrate());
    }

    public function test_create_and_migrate_without_output_use_console_output()
    {
        $basePath = sys_get_temp_dir() . '/bytic-migrations-' . bin2hex(random_bytes(8));
        mkdir($basePath);
        mkdir($basePath . '/migrations');

        try {
            $code = <<<'PHP'
require $argv[1] . '/vendor/autoload.php';
$config = new \ByTIC\Migrations\Config\Config();
$config->setPath($argv[2] . '/migrations');
$config->addEnviroment('local', ['adapter' => 'sqlite', 'name' => $argv[2] . '/database']);
$migrator = new \ByTIC\Migrations\Migrator();
$migrator->setConfig($config);
\ByTIC\Migrations\Utility\Helper::setBasePath($argv[2]);
$status = $migrator->create(['name' => 'CreateExample']);
exit($status === 0 ? $migrator->migrate() : $status);
PHP;
            $process = new Process([PHP_BINARY, '-r', $code, PROJECT_BASE_PATH, $basePath]);
            $process->run();

            self::assertSame(0, $process->getExitCode(), $process->getErrorOutput() . $process->getOutput());
            self::assertStringContainsString('create_example.php', $process->getOutput());
            self::assertStringContainsString('All Done', $process->getOutput());
            self::assertCount(1, glob($basePath . '/migrations/*_create_example.php'));
            self::assertFileDoesNotExist($basePath . '/bootstrap/cache/migrations.php');
        } finally {
            foreach (glob($basePath . '/migrations/*.php') as $file) {
                unlink($file);
            }
            rmdir($basePath . '/migrations');
            if (is_file($basePath . '/database.sqlite3')) {
                unlink($basePath . '/database.sqlite3');
            }
            if (is_file($basePath . '/bootstrap/cache/migrations.php')) {
                unlink($basePath . '/bootstrap/cache/migrations.php');
            }
            if (is_dir($basePath . '/bootstrap/cache')) {
                rmdir($basePath . '/bootstrap/cache');
            }
            if (is_dir($basePath . '/bootstrap')) {
                rmdir($basePath . '/bootstrap');
            }
            rmdir($basePath);
        }
    }
}
