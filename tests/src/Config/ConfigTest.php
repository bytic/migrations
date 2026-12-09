<?php

namespace ByTIC\Migrations\Tests\Config;

use ByTIC\Migrations\Tests\AbstractTest;
use ByTIC\Migrations\Config\Config;

/**
 * Class ConfigTest.
 */
class ConfigTest extends AbstractTest
{
    public function test_fromConfig()
    {
        $configParams = @require PROJECT_BASE_PATH . '/config/migrations.php';
        $config = Config::fromConfig($configParams);

        $params = $config->toArray();
        self::assertCount(8, $params['environments']['local']);
    }

    public function test_noConfig()
    {
        $config = new Config();

        self::assertSame(['paths' => ['migrations' => [], 'seeds' => []], 'environments' => []], $config->toArray());
    }

    public function test_addBasePath()
    {
        $config = new Config();
        $basePath = TEST_FIXTURE_PATH . DIRECTORY_SEPARATOR . 'directions';
        $config->addBasePath($basePath);
        self::assertSame(
            [
                'paths' => [
                    'migrations' => [$basePath . DIRECTORY_SEPARATOR . 'migrations'],
                    'seeds'      => [$basePath . DIRECTORY_SEPARATOR . 'seeds'],
                ],
                'environments' => [],
            ],
            $config->toArray()
        );
    }

    public function test_addEnviromentFromEnv()
    {
        $config = new Config();

        $_ENV['DB_HOST'] = 'localhost';
        $_ENV['DB_DATABASE'] = 'mydb';
        $_ENV['DB_USERNAME'] = 'root';
        $_ENV['DB_PASSWORD'] = 'pass';

        $config->addEnviromentFromEnv();
        $params = $config->toArray();

        self::assertSame(
            [
                'host'      => 'localhost',
                'name'      => 'mydb',
                'user'      => 'root',
                'pass'      => 'pass',
                'adapter'   => 'mysql',
                'port'      => '3306',
                'charset'   => 'utf8',
                'collation' => 'utf8_unicode_ci',
            ],
            $params['environments']['local']
        );
    }

    public function test_environment_values_preserve_zero()
    {
        $previousPassword = $_ENV['DB_PASSWORD'] ?? null;
        try {
            $_ENV['DB_PASSWORD'] = '0';
            $config = new Config();
            $config->addEnviromentFromEnv('local');
            $_ENV['DB_PASSWORD'] = 'different';
            $config->addEnviromentFromEnv('explicit', ['pass' => '0']);

            self::assertSame('0', $config->toArray()['environments']['local']['pass']);
            self::assertSame('0', $config->toArray()['environments']['explicit']['pass']);
        } finally {
            if ($previousPassword === null) {
                unset($_ENV['DB_PASSWORD']);
            } else {
                $_ENV['DB_PASSWORD'] = $previousPassword;
            }
        }
    }

    public function test_save_php_reports_write_failures()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unable to write migrations configuration');

        (new Config())->savePhp(TEST_FIXTURE_PATH);
    }
}
