<?php

namespace ArouiTarek\LaravelDbSync\Exceptions;

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use Exception;

class ConnectionFailedException extends Exception
{
    public static function make(DatabaseConfig $config, string $error): self
    {
        $message = sprintf(
            'Failed to connect to database "%s" on %s:%d — %s',
            $config->database,
            $config->host,
            $config->port,
            $error,
        );

        return new self($message);
    }
}
