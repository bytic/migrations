<?php

namespace ByTIC\Migrations\Migrator\Traits;

use ByTIC\Migrations\Provider\DoctrineProvider;
use ByTIC\Migrations\Provider\PhinxProvider;
use InvalidArgumentException;
use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * Trait RunCommandsTrait
 * @package ByTIC\Migrations\Migrator\Traits
 */
trait RunCommandsTrait
{
    /**
     * @param array $arguments
     * @param $output
     * @return int
     */
    public function migrate($arguments = [], $output = null)
    {
        return $this->runCommand('migrate', $arguments, $output);
    }

    /**
     * @param array $arguments
     * @param $output
     * @return int
     */
    public function create($arguments = [], $output = null)
    {
        return $this->runCommand('create', $arguments, $output);
    }

    /**
     * @param $command
     * @param array $arguments
     * @param $output
     * @return int
     * @noinspection PhpDocMissingThrowsInspection
     */
    protected function runCommand($command, $arguments = [], $output = null)
    {
        $config = $this->getConfig()->toArray();
        $providers = $config['providers'] ?? ['phinx'];
        if (!is_array($providers) || $providers === [] || !array_is_list($providers)
            || count(array_unique($providers, SORT_REGULAR)) !== count($providers)) {
            throw new InvalidArgumentException('Migration providers must be a non-empty list without duplicates.');
        }

        $adapters = [];
        foreach ($providers as $provider) {
            if ($provider === 'phinx') {
                $adapters[$provider] = new PhinxProvider($this);
            } elseif ($provider === 'doctrine') {
                $adapters[$provider] = new DoctrineProvider($config['doctrine'] ?? []);
            } else {
                throw new InvalidArgumentException('Unknown migration provider: ' . (is_scalar($provider) ? $provider : gettype($provider)));
            }
        }

        if ($command === 'create') {
            $default = $config['default_provider'] ?? (count($providers) === 1 ? $providers[0] : 'phinx');
            if (!is_string($default) || !isset($adapters[$default])) {
                throw new InvalidArgumentException('The default migration provider must be enabled.');
            }
            $adapters = [$adapters[$default]];
        }

        $output = $output ?? new ConsoleOutput();
        foreach ($adapters as $adapter) {
            $status = $adapter->run($command, $arguments, $output);
            if ($status !== 0) {
                return $status;
            }
        }
        return 0;
    }
}
