<?php

namespace ArouiTarek\LaravelDbSync\Commands;

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\TransferOptions;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use Illuminate\Console\Command;

class DbSyncBackupCommand extends Command
{
    protected $signature = 'db-sync:backup
        {--host= : Database host}
        {--port=3306 : Database port}
        {--user= : Database username}
        {--password= : Database password}
        {--db= : Database name}
        {--tables=* : Specific tables to backup}
        {--exclude=* : Tables to exclude}
        {--compress : Enable gzip compression}
        {--compression-level=6 : Compression level 1-9}
        {--concurrency=4 : Number of parallel table dumps}
        {--timeout=0 : Timeout in seconds}
        {--output-dir= : Backup output directory}
        {--retention=0 : Number of recent backups to keep (0 = keep all)}';

    protected $description = 'Create a database backup with optional compression and retention';

    public function __construct(
        private readonly TransferOrchestrator $orchestrator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $options = $this->buildOptions();
        $backupDir = $options->backupDirectory
            ?? config('db-sync.backup_directory', storage_path('db-sync'));

        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $timestamp = date('Ymd_His');
        $dbName = $options->source->database ?: 'database';
        $ext = $options->compress ? '.sql.gz' : '.sql';
        $backupFile = sprintf('%s/%s_%s%s', $backupDir, $dbName, $timestamp, $ext);

        $this->components->info('Database Backup');
        $this->newLine();
        $this->components->twoColumnDetail('Database', sprintf('%s@%s:%d/%s',
            $options->source->username,
            $options->source->host,
            $options->source->port,
            $options->source->database,
        ));
        $this->components->twoColumnDetail('Output', $backupFile);
        $this->components->twoColumnDetail('Compression', $options->compress ? sprintf('gzip -%d', $options->compressionLevel) : 'None');
        $this->components->twoColumnDetail('Concurrency', (string) $options->concurrency);
        $this->newLine();

        $result = $this->orchestrator->backup($options);

        $this->newLine();

        if ($result->success) {
            $dumpFiles = glob($backupDir . '/' . $dbName . '_*.sql*');
            $latest = !empty($dumpFiles) ? end($dumpFiles) : null;

            $this->components->success(sprintf(
                'Backup completed: %s (%s in %.2fs)',
                $latest ?? $backupFile,
                $this->formatBytes($result->bytesTransferred),
                $result->duration,
            ));

            $this->applyRetention($backupDir, $dbName, (int) $this->option('retention'));

            return self::SUCCESS;
        }

        $this->components->error(sprintf('Backup failed: %s', $result->error ?? 'Unknown error'));

        return self::FAILURE;
    }

    protected function buildOptions(): TransferOptions
    {
        $source = new DatabaseConfig(
            host: $this->option('host') ?? config('db-sync.connection.host', '127.0.0.1'),
            port: (int) ($this->option('port') ?? config('db-sync.connection.port', 3306)),
            username: $this->option('user') ?? config('db-sync.connection.username', 'root'),
            password: $this->option('password') ?? config('db-sync.connection.password'),
            database: $this->option('db') ?? config('db-sync.connection.database', ''),
        );

        return new TransferOptions(
            source: $source,
            tables: $this->option('tables') ?: null,
            excludeTables: $this->option('exclude') ?: null,
            compress: (bool) $this->option('compress'),
            compressionLevel: (int) $this->option('compression-level'),
            concurrency: (int) $this->option('concurrency'),
            timeout: (int) $this->option('timeout'),
            backupDirectory: $this->option('output-dir'),
        );
    }

    protected function applyRetention(string $backupDir, string $dbName, int $keep): void
    {
        if ($keep <= 0) {
            return;
        }

        $pattern = sprintf('%s/%s_*.sql*', $backupDir, $dbName);
        $files = glob($pattern);

        if (count($files) <= $keep) {
            return;
        }

        sort($files);

        $toDelete = array_slice($files, 0, count($files) - $keep);

        foreach ($toDelete as $file) {
            unlink($file);
            $this->components->twoColumnDetail('Retention', sprintf('Removed old backup: %s', basename($file)));
        }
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
