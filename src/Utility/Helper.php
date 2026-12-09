<?php

namespace ByTIC\Migrations\Utility;

/**
 * Class Helper
 * @package ByTIC\Migrations\Utility
 */
class Helper
{
    use Traits\HasBasePathTrait;
    use Traits\HasCommandPathTrait;

    /**
     * @param mixed ...$parts
     * @return string
     */
    public static function normalizePath(...$parts)
    {
        if (count($parts) === 1 && is_array($parts[0])) {
            $parts = $parts[0];
        }
        return implode(DIRECTORY_SEPARATOR, $parts);
    }
}
