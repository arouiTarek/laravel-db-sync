<?php

namespace ArouiTarek\LaravelDbSync\Contracts;

use ArouiTarek\LaravelDbSync\DTOs\BinaryCheckResult;

interface BinaryCheckerInterface
{
    public function check(string $binary): BinaryCheckResult;

    public function checkAll(array $binaries): array;
}
