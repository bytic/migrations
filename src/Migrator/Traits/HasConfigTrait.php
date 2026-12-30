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
     * @return string
     */
    public function getCachedConfigPath()
    {
        $basePath = Helper::getBasePath();
        if ($basePath === null || $basePath === '') {
            throw new RuntimeException('Unable to locate the application base path for the migrations configuration.');
        }

        $path = Helper::normalizePath($basePath, 'bootstrap', 'cache', 'migrations.php');
        if (!file_exists($path)) {
            $this->generateCachedConfig($path);
        }
        return $path;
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
