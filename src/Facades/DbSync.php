<?php

namespace ArouiTarek\LaravelDbSync\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \ArouiTarek\LaravelDbSync\DTOs\BinaryCheckResult check(string $binary)
 * @method static array checkAll(array $binaries)
 * @method static \ArouiTarek\LaravelDbSync\DTOs\BinaryCheckResult assertFound(string $binary)
 *
 * @see \ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface
 */
class DbSync extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'db-sync';
    }
}
