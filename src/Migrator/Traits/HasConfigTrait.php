<?php

namespace ByTIC\Migrations\Migrator\Traits;

use ByTIC\Migrations\Config\Config;
use ByTIC\Migrations\Utility\Helper;
use RuntimeException;

/**
 * Trait HasConfigTrait
 * @package ByTIC\Migrations\Migrator\Traits
 */
trait HasConfigTrait
{
    /**
     * @var null|Config
     */
    protected $config = null;

    /**
     * @return Config
     */
    public function getConfig()
    {
        if ($this->config === null) {
            $this->initConfig();
        }
        return $this->config;
    }

    /**
     * @param null $config
     */
    public function setConfig($config)
    {
        $this->config = $config;
    }

    /**
     * Writes the configuration, database password included, to a file.
     *
     * @deprecated The commands no longer need the file. They use getConfig() directly.
     *
     * @return string
     */
    public function getCachedConfigPath()
    {
        $path = $this->configPath();
        if (!file_exists($path)) {
            $this->generateCachedConfig($path);
        }
        return $path;
    }

    /**
     * A configuration file that somebody wrote by hand is still used. The files that earlier
     * versions generated are deleted: they hold the database password and go out of date.
     */
    public function customConfigPath(): ?string
    {
        $path = $this->configPath();
        if (!is_file($path)) {
            return null;
        }
        if (!str_starts_with((string) file_get_contents($path), '<?php return array (')) {
            return $path;
        }
        if (!@unlink($path)) {
            trigger_error(sprintf('"%s" holds the database password and could not be deleted.', $path), E_USER_WARNING);
        }
        return null;
    }

    public function configPath(): string
    {
        $basePath = Helper::getBasePath();
        if ($basePath === null || $basePath === '') {
            throw new RuntimeException('Unable to locate the application base path for the migrations configuration.');
        }

        return Helper::normalizePath($basePath, 'bootstrap', 'cache', 'migrations.php');
    }

    /**
     * @param $path
     */
    protected function generateCachedConfig($path)
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Unable to create migrations cache directory "%s".', $directory));
        }

        $params = $this->getConfig()->toArray();
        unset($params['providers'], $params['default_provider'], $params['doctrine']);
        Config::fromConfig($params)->savePhp($path);
    }

    protected function initConfig()
    {
        $this->setConfig($this->generateConfig());
    }

    /**
     * @return Config
     */
    protected function generateConfig()
    {
        $container = app();
        if ($container && $container->has('config') && config()->has('migrations')) {
            return Config::fromConfig(config()->get('migrations')->toArray());
        }

        $config = new Config();
        $config->initPaths('migrations');
        $config->initPaths('seeds');
        $config->addEnviromentFromEnv();
        return $config;
    }
}
