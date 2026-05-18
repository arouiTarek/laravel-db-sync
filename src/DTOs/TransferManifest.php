<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class TransferManifest
{
    /** @param Checkpoint[] $checkpoints */
    public function __construct(
        readonly public string $id,
        readonly public string $database,
        readonly public string $createdAt,
        readonly public array $checkpoints = [],
        readonly public int $concurrency = 4,
        readonly public string $status = 'pending',
    ) {}

    public static function create(string $database, array $tables, string $outputDir, int $concurrency = 4): self
    {
        $checkpoints = [];
        foreach ($tables as $table) {
            $checkpoints[] = Checkpoint::start(
                tableName: $table,
                outputFile: $outputDir . DIRECTORY_SEPARATOR . $table . '.sql',
            );
        }

        return new self(
            id: uniqid('transfer_', true),
            database: $database,
            createdAt: date('Y-m-d H:i:s'),
            checkpoints: $checkpoints,
            concurrency: $concurrency,
            status: 'in_progress',
        );
    }

    public function getCheckpoint(string $tableName): ?Checkpoint
    {
        foreach ($this->checkpoints as $checkpoint) {
            if ($checkpoint->tableName === $tableName) {
                return $checkpoint;
            }
        }

        return null;
    }

    public function getRemainingTables(): array
    {
        return array_values(array_map(
            fn (Checkpoint $cp) => $cp->tableName,
            array_filter($this->checkpoints, fn (Checkpoint $cp) => !$cp->completed),
        ));
    }

    public function isComplete(): bool
    {
        return empty($this->getRemainingTables());
    }

    public function withCheckpoint(Checkpoint $checkpoint): self
    {
        $checkpoints = [];

        foreach ($this->checkpoints as $cp) {
            if ($cp->tableName === $checkpoint->tableName) {
                $checkpoints[] = $checkpoint;
            } else {
                $checkpoints[] = $cp;
            }
        }

        return new self(
            id: $this->id,
            database: $this->database,
            createdAt: $this->createdAt,
            checkpoints: $checkpoints,
            concurrency: $this->concurrency,
            status: $this->isComplete() ? 'completed' : $this->status,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'database' => $this->database,
            'created_at' => $this->createdAt,
            'concurrency' => $this->concurrency,
            'status' => $this->status,
            'checkpoints' => array_map(fn (Checkpoint $cp) => $cp->toArray(), $this->checkpoints),
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            database: $data['database'],
            createdAt: $data['created_at'],
            checkpoints: array_map([Checkpoint::class, 'fromArray'], $data['checkpoints'] ?? []),
            concurrency: $data['concurrency'] ?? 4,
            status: $data['status'] ?? 'pending',
        );
    }
}
