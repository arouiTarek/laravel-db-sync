<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class Checkpoint
{
    public function __construct(
        readonly public string $tableName,
        readonly public string $outputFile,
        readonly public int $fileSize = 0,
        readonly public ?string $checksum = null,
        readonly public ?string $startedAt = null,
        readonly public ?string $completedAt = null,
        readonly public bool $completed = false,
    ) {}

    public static function start(string $tableName, string $outputFile): self
    {
        return new self(
            tableName: $tableName,
            outputFile: $outputFile,
            startedAt: date('Y-m-d H:i:s'),
        );
    }

    public function complete(int $fileSize, ?string $checksum = null): self
    {
        return new self(
            tableName: $this->tableName,
            outputFile: $this->outputFile,
            fileSize: $fileSize,
            checksum: $checksum,
            startedAt: $this->startedAt,
            completedAt: date('Y-m-d H:i:s'),
            completed: true,
        );
    }

    public function toArray(): array
    {
        return [
            'table_name' => $this->tableName,
            'output_file' => $this->outputFile,
            'file_size' => $this->fileSize,
            'checksum' => $this->checksum,
            'started_at' => $this->startedAt,
            'completed_at' => $this->completedAt,
            'completed' => $this->completed,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            tableName: $data['table_name'],
            outputFile: $data['output_file'],
            fileSize: $data['file_size'] ?? 0,
            checksum: $data['checksum'] ?? null,
            startedAt: $data['started_at'] ?? null,
            completedAt: $data['completed_at'] ?? null,
            completed: $data['completed'] ?? false,
        );
    }
}
