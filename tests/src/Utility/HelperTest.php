<?php

namespace ByTIC\Migrations\Tests\Utility;

use ByTIC\Migrations\Tests\AbstractTest;
use ByTIC\Migrations\Utility\Helper;

class HelperTest extends AbstractTest
{
    public function test_normalize_path_accepts_empty_and_single_element_arrays()
    {
        self::assertSame('', Helper::normalizePath());
        self::assertSame('', Helper::normalizePath([]));
        self::assertSame('database', Helper::normalizePath(['database']));
        self::assertSame('database' . DIRECTORY_SEPARATOR . 'migrations', Helper::normalizePath(['database', 'migrations']));
    }
}
