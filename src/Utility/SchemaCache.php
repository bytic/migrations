<?php

declare(strict_types=1);

namespace ByTIC\Migrations\Utility;

use Nip\Database\Metadata\Cache;
use Nip\Records\Mapping\MappingManager;
use Throwable;

/**
 * bytic/database and bytic/orm store the columns of the tables. Without a new read
 * after a migration, records do not save the new columns.
 */
class SchemaCache
{
    public static function clear(): void
    {
        if (class_exists(Cache::class)) {
            self::quietly(static fn () => self::removeFiles((new Cache())->cachePath()));
        }

        if (method_exists(MappingManager::class, 'clearCache')) {
            self::quietly(static fn () => MappingManager::clearCache());
        }
    }

    protected static function removeFiles(string $folder): void
    {
        foreach (glob(rtrim($folder, '/\\') . '/*.php') ?: [] as $file) {
            @unlink($file);
        }
    }

    /**
     * An application without a cache can still migrate.
     */
    private static function quietly(callable $clear): void
    {
        try {
            $clear();
        } catch (Throwable) {
        }
    }
}
