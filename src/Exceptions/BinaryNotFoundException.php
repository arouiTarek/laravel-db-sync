<?php

namespace ArouiTarek\LaravelDbSync\Exceptions;

use Exception;

class BinaryNotFoundException extends Exception
{
    public static function make(string $binary, ?string $path = null): self
    {
        $message = sprintf(
            'Required binary "%s" was not found%s.',
            $binary,
            $path ? " at path [{$path}]" : ' in system PATH'
        );

        return new self($message);
    }
}
