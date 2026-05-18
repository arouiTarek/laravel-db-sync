<?php

namespace ArouiTarek\LaravelDbSync\Providers;

use ArouiTarek\LaravelDbSync\Commands\DbSyncBackupCommand;
use ArouiTarek\LaravelDbSync\Commands\DbSyncImportCommand;
use ArouiTarek\LaravelDbSync\Commands\DbSyncMonitorCommand;
use ArouiTarek\LaravelDbSync\Commands\DbSyncTestCommand;
use ArouiTarek\LaravelDbSync\Commands\DbSyncTransferCommand;
use ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface;
use ArouiTarek\LaravelDbSync\Contracts\CompressionEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ConnectionValidatorInterface;
use ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ImportEngineInterface;
use ArouiTarek\LaravelDbSync\Services\BinaryCheckerService;
use ArouiTarek\LaravelDbSync\Services\Compress\GzipService;
use ArouiTarek\LaravelDbSync\Services\ConnectionValidator;
use ArouiTarek\LaravelDbSync\Services\Export\MySqlDumpService;
use ArouiTarek\LaravelDbSync\Services\Import\MySqlImportService;
use ArouiTarek\LaravelDbSync\Services\Stream\CheckpointManager;
use ArouiTarek\LaravelDbSync\Services\Stream\ParallelDumpService;
use ArouiTarek\LaravelDbSync\Services\Stream\ProcessStream;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class DbSyncServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('db-sync')
            ->hasConfigFile('db-sync')
            ->hasCommands([
                DbSyncTestCommand::class,
                DbSyncTransferCommand::class,
                DbSyncBackupCommand::class,
                DbSyncImportCommand::class,
                DbSyncMonitorCommand::class,
            ]);
    }

    public function registeringPackage(): void
    {
        $this->app->bind(BinaryCheckerInterface::class, BinaryCheckerService::class);

        $this->app->bind(ExportEngineInterface::class, MySqlDumpService::class);

        $this->app->bind(ConnectionValidatorInterface::class, ConnectionValidator::class);

        $this->app->bind(CompressionEngineInterface::class, GzipService::class);

        $this->app->bind(ImportEngineInterface::class, MySqlImportService::class);

        $this->app->singleton(ProcessStream::class);

        $this->app->singleton(CheckpointManager::class, function ($app) {
            $backupDir = config('db-sync.backup_directory', storage_path('db-sync'));

            return new CheckpointManager($backupDir);
        });

        $this->app->singleton(ParallelDumpService::class);

        $this->app->singleton(TransferOrchestrator::class);

        $this->app->bind('db-sync', BinaryCheckerService::class);
    }
}
