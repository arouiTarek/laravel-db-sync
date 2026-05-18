<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class TransferResult
{
    public function __construct(
        readonly public bool $success,
        readonly public array $steps = [],
        readonly public float $duration = 0.0,
        readonly public int $bytesTransferred = 0,
        readonly public ?string $error = null,
        readonly public ?string $output = null,
    ) {}

    public function failed(): bool
    {
        return !$this->success;
    }

    public function throughput(): float
    {
        return $this->duration > 0 ? $this->bytesTransferred / $this->duration : 0.0;
    }

    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'steps' => array_map(
                fn (StreamResult|TransferResult $s) => $s instanceof StreamResult ? $s->toArray() : $s->toArray(),
                $this->steps,
            ),
            'duration' => $this->duration,
            'bytes_transferred' => $this->bytesTransferred,
            'throughput' => $this->throughput(),
            'error' => $this->error,
            'output' => $this->output,
        ];
    }
}
