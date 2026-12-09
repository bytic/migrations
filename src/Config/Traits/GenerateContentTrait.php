<?php

namespace ByTIC\Migrations\Config\Traits;

use RuntimeException;

/**
 * Trait GenerateContentTrait
 * @package ByTIC\Migrations\Config\Traits
 */
trait GenerateContentTrait
{
    /**
     * @param $configPath
     */
    public function savePhp($configPath)
    {
        if (@file_put_contents($configPath, $this->generatePhpContent(), LOCK_EX) === false) {
            throw new RuntimeException(sprintf('Unable to write migrations configuration to "%s".', $configPath));
        }
    }

    /**
     * @return string
     */
    public function generatePhpContent()
    {
        return '<?php return ' . var_export($this->params, true) . ';' . PHP_EOL;
    }
}