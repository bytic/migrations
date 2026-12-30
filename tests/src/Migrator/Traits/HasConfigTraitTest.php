<?php

namespace ByTIC\Migrations\Tests\Migrator\Traits;

use ByTIC\Migrations\Migrator;
use ByTIC\Migrations\Tests\AbstractTest;
use ByTIC\Migrations\Utility\Helper;
use Nip\Container\Container;

/**
 * Class HasConfigTraitTest
 * @package ByTIC\Migrations\Tests\Migrator\Traits
 */
class HasConfigTraitTest extends AbstractTest
{
    public function test_getCachedConfigPath()
    {
        $migrator = new Migrator();
        Helper::setBasePath(TEST_FIXTURE_PATH);

        $configPath = $migrator->getCachedConfigPath();
        self::assertFileExists($configPath);

        $data = require $configPath;
        self::assertIsArray($data);

        self::assertCount(1, $data['paths']['migrations']);
        self::assertCount(1, $data['paths']['seeds']);
        self::assertCount(1, $data['environments']);
    }

    public function test_cache_directory_is_created_on_first_use()
    {
        $basePath = sys_get_temp_dir() . '/bytic-migrations-' . bin2hex(random_bytes(8));
        mkdir($basePath);
        Helper::setBasePath($basePath);

        try {
            $path = (new Migrator())->getCachedConfigPath();
            self::assertFileExists($path);
            self::assertIsArray(require $path);
        } finally {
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

    public function test_generated_file_is_deleted_and_custom_file_is_kept()
    {
        $basePath = sys_get_temp_dir() . '/bytic-migrations-' . bin2hex(random_bytes(8));
        mkdir($basePath . '/bootstrap/cache', 0777, true);
        Helper::setBasePath($basePath);
        $migrator = new Migrator();

        try {
            $path = $migrator->getCachedConfigPath();
            self::assertNull($migrator->customConfigPath());
            self::assertFileDoesNotExist($path);

            file_put_contents($path, "<?php\n\nreturn ['paths' => []];\n");
            self::assertSame($path, $migrator->customConfigPath());
            self::assertFileExists($path);
        } finally {
            @unlink($basePath . '/bootstrap/cache/migrations.php');
            rmdir($basePath . '/bootstrap/cache');
            rmdir($basePath . '/bootstrap');
            rmdir($basePath);
        }
    }

    public function test_configuration_errors_are_not_silenced()
    {
        $originalContainer = Container::getInstance();
        Container::setInstance(new Container());
        \Nip\Container\Utility\Container::container(true);
        $config = \Mockery::mock();
        $config->shouldReceive('has')->with('migrations')->andThrow(new \RuntimeException('Invalid configuration'));
        Container::getInstance()->set('config', $config);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Invalid configuration');
            (new Migrator())->getConfig();
        } finally {
            Container::setInstance($originalContainer);
            \Nip\Container\Utility\Container::container(true);
        }

    }

    public function test_application_configuration_is_used()
    {
        $originalContainer = Container::getInstance();
        Container::setInstance(new Container());
        \Nip\Container\Utility\Container::container(true);
        Container::getInstance()->set('config', new \Nip\Config\Config([
            'migrations' => ['paths' => ['migrations' => ['custom']]],
        ]));

        try {
            self::assertSame(['custom'], (new Migrator())->paths());
        } finally {
            Container::setInstance($originalContainer);
            \Nip\Container\Utility\Container::container(true);
        }
    }
}
