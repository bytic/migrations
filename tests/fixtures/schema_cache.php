<?php

// Stand-ins for bytic/database and bytic/orm, which this package does not require

namespace Nip\Database\Metadata {
    class Cache
    {
        public static string $folder = '';

        public function cachePath()
        {
            return self::$folder . '/';
        }
    }
}

namespace Nip\Records\Mapping {
    class MappingManager
    {
        public static int $cleared = 0;

        public static function clearCache(): void
        {
            ++self::$cleared;
        }
    }
}
