<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class BinaryCheckResult
{
    public function __construct(
        readonly public string $binary,
        readonly public bool $found,
        readonly public ?string $path = null,
        readonly public ?string $version = null,
        readonly public ?string $error = null,
    ) {}

    public function found(): bool
    {
        return $this->found;
    }

    public function toArray(): array
    {
        return [
            'binary' => $this->binary,
            'found' => $this->found,
            'path' => $this->path,
            'version' => $this->version,
            'error' => $this->error,
        ];
    }
}
