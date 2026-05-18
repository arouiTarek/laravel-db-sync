<?php

namespace ArouiTarek\LaravelDbSync\Commands;

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\TransferOptions;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use Illuminate\Console\Command;

class DbSyncTransferCommand extends Command
{
    protected $signature = 'db-sync:transfer
        {--source-host= : Source database host}
        {--source-port=3306 : Source database port}
        {--source-user= : Source database username}
        {--source-password= : Source database password}
        {--source-db= : Source database name}
        {--dest-host= : Destination database host (defaults to source)}
        {--dest-port=3306 : Destination database port}
        {--dest-user= : Destination database username}
        {--dest-password= : Destination database password}
        {--dest-db= : Destination database name (defaults to source)}
        {--tables=* : Specific tables to transfer}
        {--exclude=* : Tables to exclude}
        {--compress : Enable gzip compression during transfer}
        {--compression-level=6 : Compression level 1-9}
        {--concurrency=4 : Number of parallel table dumps}
        {--timeout=0 : Timeout in seconds}
        {--drop-tables : Drop existing tables on destination before import}
        {--backup-dir= : Directory for temporary dump files}
        {--resume= : Resume from a previous manifest ID}';

    protected $description = 'Transfer a database from source to destination';

    public function __construct(
        private readonly TransferOrchestrator $orchestrator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $options = $this->buildOptions();

        $this->components->info('Database Transfer');
        $this->newLine();

        $this->displayConfig($options);

        $result = $this->orchestrator->transfer($options);

        $this->newLine();
        $this->displayResult($result);

        return $result->success ? self::SUCCESS : self::FAILURE;
    }

    protected function buildOptions(): TransferOptions
    {
        $source = new DatabaseConfig(
            host: $this->option('source-host') ?? config('db-sync.connection.host', '127.0.0.1'),
            port: (int) ($this->option('source-port') ?? config('db-sync.connection.port', 3306)),
            username: $this->option('source-user') ?? config('db-sync.connection.username', 'root'),
            password: $this->option('source-password') ?? config('db-sync.connection.password'),
            database: $this->option('source-db') ?? config('db-sync.connection.database', ''),
        );

        $destDb = $this->option('dest-db') ?? $source->database;

        if ($this->option('dest-host') || $this->option('dest-user') || $destDb !== $source->database) {
            $destination = new DatabaseConfig(
                host: $this->option('dest-host') ?? $source->host,
                port: (int) ($this->option('dest-port') ?? $source->port),
                username: $this->option('dest-user') ?? $source->username,
                password: $this->option('dest-password') ?? $source->password,
                database: $destDb,
            );
        } else {
            $destination = null;
        }

        return new TransferOptions(
            source: $source,
            destination: $destination,
            tables: $this->option('tables') ?: null,
            excludeTables: $this->option('exclude') ?: null,
            compress: (bool) $this->option('compress'),
            compressionLevel: (int) $this->option('compression-level'),
            concurrency: (int) $this->option('concurrency'),
            timeout: (int) $this->option('timeout'),
            dropTables: (bool) $this->option('drop-tables'),
            backupDirectory: $this->option('backup-dir'),
            manifestId: $this->option('resume'),
        );
    }

    protected function displayConfig(TransferOptions $options): void
    {
        $this->components->twoColumnDetail('Source', sprintf('%s@%s:%d/%s',
            $options->source->username,
            $options->source->host,
            $options->source->port,
            $options->source->database,
        ));

        if (!$options->isSameServer()) {
            $this->components->twoColumnDetail('Destination', sprintf('%s@%s:%d/%s',
                $options->destination()->username,
                $options->destination()->host,
                $options->destination()->port,
                $options->destination()->database,
            ));
        } else {
            $this->components->twoColumnDetail('Destination', 'Same as source');
        }

        $this->components->twoColumnDetail('Tables', $options->tables !== null ? implode(', ', $options->tables) : 'All');
        $this->components->twoColumnDetail('Concurrency', (string) $options->concurrency);
        $this->components->twoColumnDetail('Compression', $options->compress ? sprintf('gzip -%d', $options->compressionLevel) : 'None');
    }

    protected function displayResult(\ArouiTarek\LaravelDbSync\DTOs\TransferResult $result): void
    {
        if ($result->success) {
            $this->components->success('Transfer completed successfully');
        } else {
            $this->components->error(sprintf('Transfer failed: %s', $result->error ?? 'Unknown error'));
        }

        $this->components->twoColumnDetail('Duration', sprintf('%.2f seconds', $result->duration));
        $this->components->twoColumnDetail('Transferred', $this->formatBytes($result->bytesTransferred));
        $this->components->twoColumnDetail('Throughput', sprintf('%s/s', $this->formatBytes((int) $result->throughput())));
    }

    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return sprintf('%.1f %s', $bytes, $units[$i]);
    }
}
