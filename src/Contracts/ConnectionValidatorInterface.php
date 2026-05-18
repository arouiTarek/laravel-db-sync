<?php

namespace ArouiTarek\LaravelDbSync\Contracts;

use ArouiTarek\LaravelDbSync\DTOs\ConnectionResult;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;

interface ConnectionValidatorInterface
{
    public function validate(DatabaseConfig $config): ConnectionResult;

    public function assertCanConnect(DatabaseConfig $config): void;
}
