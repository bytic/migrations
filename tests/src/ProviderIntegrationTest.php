<?php

namespace ByTIC\Migrations\Tests;

use ByTIC\Migrations\Config\Config;
use ByTIC\Migrations\Console\MigrateCommand;
use ByTIC\Migrations\Migrator;
use ByTIC\Migrations\Utility\Helper;
use Nip\Container\Container;
use PDO;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Tester\CommandTester;

class ProviderIntegrationTest extends AbstractTest
{
    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->basePath = sys_get_temp_dir() . '/bytic-provider-' . bin2hex(random_bytes(8));
        mkdir($this->basePath);
        Helper::setBasePath($this->basePath);
    }

    public function tearDown(): void
    {
        parent::tearDown();
        foreach (glob($this->basePath . '/generated/*.php') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->basePath . '/generated')) {
            rmdir($this->basePath . '/generated');
        }
        foreach (['database.sqlite3', 'bootstrap/cache/migrations.php'] as $file) {
            if (is_file($this->basePath . '/' . $file)) {
                unlink($this->basePath . '/' . $file);
            }
        }
        foreach (['bootstrap/cache', 'bootstrap'] as $directory) {
            if (is_dir($this->basePath . '/' . $directory)) {
                rmdir($this->basePath . '/' . $directory);
            }
        }
        rmdir($this->basePath);
    }

    private function configuration(array $providers): array
    {
        return [
            'providers' => $providers,
            'default_provider' => 'doctrine',
            'paths' => ['migrations' => [TEST_FIXTURE_PATH . '/provider/phinx'], 'seeds' => []],
            'environments' => [
                'default_environment' => 'local',
                'local' => ['adapter' => 'sqlite', 'name' => $this->basePath . '/database'],
            ],
            'doctrine' => [
                'connection' => ['driver' => 'pdo_sqlite', 'path' => $this->basePath . '/database.sqlite3'],
                'migrations' => ['migrations_paths' => ['TestDoctrineMigrations' => TEST_FIXTURE_PATH . '/provider/doctrine']],
            ],
        ];
    }

    public function test_both_providers_migrate_and_track_separate_histories(): void
    {
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($this->configuration(['phinx', 'doctrine'])));
        $output = new BufferedOutput();

        self::assertSame(0, $migrator->migrate(['--interactive' => false], $output));
        self::assertSame(0, $migrator->migrate(['--interactive' => false], $output));
        $db = new PDO('sqlite:' . $this->basePath . '/database.sqlite3');
        self::assertSame(1, (int) $db->query('SELECT COUNT(*) FROM phinxlog')->fetchColumn());
        self::assertSame(1, (int) $db->query('SELECT COUNT(*) FROM doctrine_migration_versions')->fetchColumn());
        self::assertSame(1, (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'doctrine_records'")->fetchColumn());
    }

    public function test_command_runs_both_providers_without_interaction(): void
    {
        $container = Container::getInstance();
        $previous = $container->has('migrations.migrator') ? $container->get('migrations.migrator') : null;
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($this->configuration(['phinx', 'doctrine'])));
        $container->set('migrations.migrator', $migrator);

        try {
            $tester = new CommandTester(new MigrateCommand());
            self::assertSame(0, $tester->execute([], ['interactive' => false]), $tester->getDisplay());
            $cachedConfig = require $migrator->getCachedConfigPath();
            self::assertArrayNotHasKey('doctrine', $cachedConfig);
            self::assertArrayNotHasKey('providers', $cachedConfig);
        } finally {
            $container->set('migrations.migrator', $previous);
        }
    }

    public function test_doctrine_generates_migrations_when_selected(): void
    {
        mkdir($this->basePath . '/generated');
        $config = $this->configuration(['doctrine']);
        unset($config['default_provider']);
        $config['doctrine']['migrations']['migrations_paths'] = ['GeneratedMigrations' => $this->basePath . '/generated'];
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($config));

        self::assertSame(0, $migrator->create(['name' => null, '--interactive' => false], new BufferedOutput()));
        self::assertCount(1, glob($this->basePath . '/generated/Version*.php'));
    }

    public function test_create_uses_the_explicit_default_of_two_providers(): void
    {
        [$status, $doctrine, $phinx] = $this->createWithBothProviders('doctrine', null);

        self::assertSame(0, $status);
        self::assertCount(1, $doctrine);
        self::assertCount(0, $phinx);
    }

    public function test_create_uses_phinx_when_two_providers_have_no_default(): void
    {
        [$status, $doctrine, $phinx] = $this->createWithBothProviders(null, 'CreateUsers');

        self::assertSame(0, $status);
        self::assertCount(0, $doctrine);
        self::assertCount(1, $phinx);
    }

    /**
     * @return array{int, string[], string[]} The status, and the files generated by Doctrine and by Phinx
     */
    private function createWithBothProviders(?string $default, ?string $name): array
    {
        mkdir($this->basePath . '/generated');
        $config = $this->configuration(['phinx', 'doctrine']);
        unset($config['default_provider']);
        if ($default !== null) {
            $config['default_provider'] = $default;
        }
        // Both write to the same directory, but name their files differently
        $config['paths']['migrations'] = [$this->basePath . '/generated'];
        $config['doctrine']['migrations']['migrations_paths'] = ['GeneratedMigrations' => $this->basePath . '/generated'];
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($config));

        $status = $migrator->create(['name' => $name, '--interactive' => false], new BufferedOutput());

        return [
            $status,
            glob($this->basePath . '/generated/Version*.php'),
            glob($this->basePath . '/generated/*_create_users.php'),
        ];
    }

    public function test_invalid_default_provider_is_rejected(): void
    {
        $config = $this->configuration(['phinx']);
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($config));
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('default migration provider');
        $migrator->create();
    }

    public function test_unknown_provider_is_rejected_before_migrations_run(): void
    {
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($this->configuration(['phinx', 'unknown'])));
        try {
            $migrator->migrate(['--interactive' => false], new BufferedOutput());
            self::fail('Expected an invalid provider error.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('Unknown migration provider', $exception->getMessage());
            self::assertFileDoesNotExist($this->basePath . '/database.sqlite3');
        }
    }

    public function test_failure_stops_subsequent_providers(): void
    {
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($this->configuration(['doctrine', 'phinx'])));

        self::assertNotSame(0, $migrator->migrate(['version' => 'does-not-exist', '--interactive' => false], new BufferedOutput()));
        $db = new PDO('sqlite:' . $this->basePath . '/database.sqlite3');
        self::assertSame(0, (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'phinxlog'")->fetchColumn());
    }

    public function test_doctrine_rejects_a_named_migration(): void
    {
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($this->configuration(['doctrine'])));
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('omit the migration name');

        $migrator->create(['name' => 'CreateUsers'], new BufferedOutput());
    }

    public function test_provider_order_is_respected_when_migrations_fail(): void
    {
        $migrator = new Migrator();
        $migrator->setConfig(Config::fromConfig($this->configuration(['doctrine', 'phinx'])));
        try {
            $migrator->migrate(['--interactive' => false], new BufferedOutput());
            self::fail('Doctrine should fail before the Phinx table exists.');
        } catch (\Doctrine\DBAL\Exception $exception) {
            self::assertStringContainsString('phinx_records', $exception->getMessage());
            $db = new PDO('sqlite:' . $this->basePath . '/database.sqlite3');
            self::assertSame(0, (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'phinxlog'")->fetchColumn());
        }
    }
}
