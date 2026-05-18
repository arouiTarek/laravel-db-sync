<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class ConnectionResult
{
    public function __construct(
        readonly public bool $success,
        readonly public string $message = '',
        readonly public ?string $serverVersion = null,
        readonly public ?string $error = null,
    ) {}

    public function successful(): bool
    {
        return $this->success;
    }

    public function failed(): bool
    {
        return !$this->success;
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'message' => $this->message,
            'server_version' => $this->serverVersion,
            'error' => $this->error,
        ];
    }
}
