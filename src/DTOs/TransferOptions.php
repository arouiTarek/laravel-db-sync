<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class TransferOptions
{
    public function __construct(
        readonly public DatabaseConfig $source,
        readonly public ?DatabaseConfig $destination = null,
        readonly public ?array $tables = null,
        readonly public ?array $excludeTables = null,
        readonly public bool $compress = false,
        readonly public int $compressionLevel = 6,
        readonly public int $concurrency = 4,
        readonly public int $timeout = 0,
        readonly public bool $dropTables = false,
        readonly public bool $dryRun = false,
        readonly public ?string $backupDirectory = null,
        readonly public ?string $importPath = null,
        readonly public ?string $manifestId = null,
    ) {}

    public function destination(): DatabaseConfig
    {
        return $this->destination ?? $this->source;
    }

    public function toExportOptions(): ExportOptions
    {
        return new ExportOptions(
            tables: $this->tables,
            excludeTables: $this->excludeTables,
            timeout: $this->timeout,
        );
    }

    public function toImportOptions(): ImportOptions
    {
        return new ImportOptions(
            timeout: $this->timeout,
        );
    }

    public function isSameServer(): bool
    {
        if ($this->destination === null) {
            return true;
        }

        return $this->source->host === $this->destination->host
            && $this->source->port === $this->destination->port;
    }

    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'destination' => $this->destination?->toArray(),
            'tables' => $this->tables,
            'exclude_tables' => $this->excludeTables,
            'compress' => $this->compress,
            'compression_level' => $this->compressionLevel,
            'concurrency' => $this->concurrency,
            'timeout' => $this->timeout,
            'drop_tables' => $this->dropTables,
            'dry_run' => $this->dryRun,
            'backup_directory' => $this->backupDirectory,
            'import_path' => $this->importPath,
            'manifest_id' => $this->manifestId,
        ];
    }
}
