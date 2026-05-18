<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class StreamResult
{
    public function __construct(
        readonly public bool $success,
        readonly public int $bytesTransferred = 0,
        readonly public float $duration = 0.0,
        readonly public float $throughput = 0.0,
        readonly public ?string $output = null,
        readonly public ?string $error = null,
        readonly public array $tableResults = [],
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
            'bytes_transferred' => $this->bytesTransferred,
            'duration' => round($this->duration, 2),
            'throughput' => round($this->throughput, 2),
            'error' => $this->error,
            'table_results' => $this->tableResults,
        ];
    }
}
