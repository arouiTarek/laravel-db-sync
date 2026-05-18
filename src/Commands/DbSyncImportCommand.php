<?php

namespace ArouiTarek\LaravelDbSync\Commands;

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\TransferOptions;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use Illuminate\Console\Command;

class DbSyncImportCommand extends Command
{
    protected $signature = 'db-sync:import
        {path : Path to the SQL or SQL.GZ file to import}
        {--host= : Database host}
        {--port=3306 : Database port}
        {--user= : Database username}
        {--password= : Database password}
        {--db= : Database name}
        {--timeout=0 : Timeout in seconds}
        {--dry-run : Validate without actually importing}';

    protected $description = 'Import a SQL file into a database';

    public function __construct(
        private readonly TransferOrchestrator $orchestrator,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $path = $this->argument('path');

        if (!file_exists($path)) {
            $this->components->error(sprintf('File not found: %s', $path));

            return self::FAILURE;
        }

        if (!is_readable($path)) {
            $this->components->error(sprintf('File not readable: %s', $path));

            return self::FAILURE;
        }

        $options = $this->buildOptions($path);
        $fileSize = filesize($path);

        $this->components->info('Database Import');
        $this->newLine();
        $this->components->twoColumnDetail('Source', $path);
        $this->components->twoColumnDetail('Size', $this->formatBytes($fileSize));
        $this->components->twoColumnDetail('Target', sprintf('%s@%s:%d/%s',
            $options->destination()->username,
            $options->destination()->host,
            $options->destination()->port,
            $options->destination()->database,
        ));

        if ($options->dryRun) {
            $this->components->twoColumnDetail('Mode', 'DRY RUN');
        }

        $this->newLine();

        $result = $this->orchestrator->importFromFile($options);

        $this->newLine();

        if ($result->success) {
            if ($options->dryRun) {
                $this->components->info(sprintf('[DRY-RUN] Would import: %s', $path));
            } else {
                $this->components->success(sprintf(
                    'Import completed in %.2f seconds',
                    $result->duration,
                ));
            }

            return self::SUCCESS;
        }

        $this->components->error(sprintf('Import failed: %s', $result->error ?? 'Unknown error'));

        return self::FAILURE;
    }

    protected function buildOptions(string $path): TransferOptions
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
            timeout: (int) $this->option('timeout'),
            dryRun: (bool) $this->option('dry-run'),
            importPath: $path,
        );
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
