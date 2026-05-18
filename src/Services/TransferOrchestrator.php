<?php

namespace ArouiTarek\LaravelDbSync\Services;

use ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface;
use ArouiTarek\LaravelDbSync\Contracts\CompressionEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ConnectionValidatorInterface;
use ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ImportEngineInterface;
use ArouiTarek\LaravelDbSync\DTOs\StreamResult;
use ArouiTarek\LaravelDbSync\DTOs\TransferOptions;
use ArouiTarek\LaravelDbSync\DTOs\TransferResult;
use ArouiTarek\LaravelDbSync\Services\Stream\CheckpointManager;
use ArouiTarek\LaravelDbSync\Services\Stream\ParallelDumpService;
use ArouiTarek\LaravelDbSync\Services\Stream\ProcessStream;
use Symfony\Component\Process\Process;

class TransferOrchestrator
{
    public function __construct(
        protected readonly BinaryCheckerInterface $binaryChecker,
        protected readonly ConnectionValidatorInterface $connectionValidator,
        protected readonly ExportEngineInterface $exportEngine,
        protected readonly CompressionEngineInterface $compressionEngine,
        protected readonly ImportEngineInterface $importEngine,
        protected readonly ParallelDumpService $parallelDumpService,
        protected readonly CheckpointManager $checkpointManager,
        protected readonly ProcessStream $processStream,
    ) {}

    public function transfer(TransferOptions $options, ?callable $onProgress = null): TransferResult
    {
        $steps = [];
        $startTime = microtime(true);

        $steps[] = $this->validateBinaries($options, $onProgress);
        if ($steps[0]->failed()) {
            return $this->buildResult($steps);
        }

        $steps[] = $this->validateSourceConnection($options, $onProgress);
        if ($steps[1]->failed()) {
            return $this->buildResult($steps);
        }

        $steps[] = $this->validateTargetConnection($options, $onProgress);
        if ($steps[2]->failed()) {
            return $this->buildResult($steps);
        }

        $exportResult = $this->runExport($options, $onProgress);
        $steps[] = $exportResult;
        if ($exportResult->failed()) {
            return $this->buildResult($steps);
        }

        $importResult = $this->runImport($options, $onProgress);
        $steps[] = $importResult;

        $duration = microtime(true) - $startTime;

        return new TransferResult(
            success: !$importResult->failed(),
            steps: $steps,
            duration: $duration,
            bytesTransferred: $exportResult->bytesTransferred,
            error: $importResult->failed() ? $importResult->error : null,
        );
    }

    public function backup(TransferOptions $options, ?callable $onProgress = null): TransferResult
    {
        $steps = [];
        $startTime = microtime(true);

        $steps[] = $this->validateBinaries($options, $onProgress);
        if ($steps[0]->failed()) {
            return $this->buildResult($steps);
        }

        $steps[] = $this->validateSourceConnection($options, $onProgress);
        if ($steps[1]->failed()) {
            return $this->buildResult($steps);
        }

        $exportResult = $this->runExport($options, $onProgress);
        $steps[] = $exportResult;

        $duration = microtime(true) - $startTime;

        return new TransferResult(
            success: !$exportResult->failed(),
            steps: $steps,
            duration: $duration,
            bytesTransferred: $exportResult->bytesTransferred,
            error: $exportResult->failed() ? $exportResult->error : null,
        );
    }

    public function importFromFile(TransferOptions $options, ?callable $onProgress = null): TransferResult
    {
        $steps = [];
        $startTime = microtime(true);

        $steps[] = $this->validateBinaries($options, $onProgress);
        if ($steps[0]->failed()) {
            return $this->buildResult($steps);
        }

        $steps[] = $this->validateTargetConnection($options, $onProgress);
        if ($steps[1]->failed()) {
            return $this->buildResult($steps);
        }

        if ($options->importPath === null || !file_exists($options->importPath)) {
            return new TransferResult(
                success: false,
                steps: $steps,
                duration: microtime(true) - $startTime,
                error: $options->importPath === null
                    ? 'No import path specified'
                    : sprintf('Import file not found: %s', $options->importPath),
            );
        }

        if ($options->dryRun) {
            return new TransferResult(
                success: true,
                steps: $steps,
                duration: microtime(true) - $startTime,
                bytesTransferred: 0,
                output: sprintf('[DRY-RUN] Would import: %s', $options->importPath),
            );
        }

        $importResult = $this->runImport($options, $onProgress);
        $steps[] = $importResult;

        $duration = microtime(true) - $startTime;

        return new TransferResult(
            success: !$importResult->failed(),
            steps: $steps,
            duration: $duration,
            bytesTransferred: $importResult->bytesTransferred,
            error: $importResult->failed() ? $importResult->error : null,
        );
    }

    public function getActiveManifests(): array
    {
        return $this->checkpointManager->listManifests();
    }

    public function getManifestProgress(string $manifestId): ?array
    {
        $manifest = $this->checkpointManager->loadManifest($manifestId);

        if ($manifest === null) {
            return null;
        }

        $total = count($manifest->checkpoints);
        $completed = 0;

        foreach ($manifest->checkpoints as $cp) {
            if ($cp->completed) {
                $completed++;
            }
        }

        return [
            'manifest' => $manifest->toArray(),
            'total_tables' => $total,
            'completed_tables' => $completed,
            'remaining_tables' => $manifest->getRemainingTables(),
            'is_complete' => $manifest->isComplete(),
            'progress_percent' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
        ];
    }

    protected function runExport(TransferOptions $options, ?callable $onProgress = null): StreamResult
    {
        $dumpDir = $options->backupDirectory
            ?? config('db-sync.backup_directory', sys_get_temp_dir() . '/db-sync');

        if (!is_dir($dumpDir)) {
            mkdir($dumpDir, 0755, true);
        }

        return $this->parallelDumpService->dump(
            config: $options->source,
            baseOptions: $options->toExportOptions(),
            tables: $options->tables ?? [],
            outputDir: $dumpDir,
            concurrency: $options->concurrency,
            onTableProgress: $onProgress,
        );
    }

    protected function runImport(TransferOptions $options, ?callable $onProgress = null): StreamResult
    {
        $dumpDir = $options->backupDirectory
            ?? config('db-sync.backup_directory', sys_get_temp_dir() . '/db-sync');

        $manifests = $this->checkpointManager->listManifests();

        if (empty($manifests)) {
            return new StreamResult(success: false, error: 'No export manifests found to import');
        }

        $latest = $manifests[0];
        $errors = [];

        foreach ($latest->checkpoints as $checkpoint) {
            if (!$checkpoint->completed) {
                continue;
            }

            $sourcePath = $checkpoint->outputFile;

            if ($options->compress && $this->compressionEngine->supports('gz')) {
                $compressedPath = $sourcePath . $this->compressionEngine->getExtension();
                $compressProcess = $this->compressionEngine->compress(
                    $sourcePath,
                    $compressedPath,
                    $options->compressionLevel,
                );
                $compressProcess->run();

                if ($compressProcess->isSuccessful() && file_exists($compressedPath)) {
                    $sourcePath = $compressedPath;
                }
            }

            $process = $this->importEngine->import(
                config: $options->destination(),
                sourcePath: $sourcePath,
                options: $options->toImportOptions(),
            );

            if ($onProgress !== null) {
                $onProgress(0, 0);
            }

            $process->wait();

            if (!$process->isSuccessful()) {
                $errors[] = sprintf(
                    'Table %s import failed: %s',
                    $checkpoint->tableName,
                    $process->getErrorOutput(),
                );
            }
        }

        return new StreamResult(
            success: empty($errors),
            error: !empty($errors) ? implode('; ', $errors) : null,
        );
    }

    protected function validateBinaries(TransferOptions $options, ?callable $onProgress = null): StreamResult
    {
        $required = ['mysqldump', 'mysql'];

        if ($options->compress) {
            $required[] = 'gzip';
        }

        $results = $this->binaryChecker->checkAll($required);
        $missing = [];

        foreach ($results as $name => $result) {
            if (!$result->found()) {
                $missing[] = $name;
            }
        }

        if (!empty($missing)) {
            return new StreamResult(
                success: false,
                error: sprintf('Required binaries not found: %s', implode(', ', $missing)),
            );
        }

        return new StreamResult(success: true, output: 'All binaries found');
    }

    protected function validateSourceConnection(TransferOptions $options, ?callable $onProgress = null): StreamResult
    {
        $result = $this->connectionValidator->validate($options->source);

        if ($result->failed()) {
            return new StreamResult(
                success: false,
                error: sprintf('Source connection failed: %s', $result->error ?? 'Unknown error'),
            );
        }

        return new StreamResult(
            success: true,
            output: sprintf('Connected to source: %s (v%s)', $options->source->host, $result->serverVersion ?? '?'),
        );
    }

    protected function validateTargetConnection(TransferOptions $options, ?callable $onProgress = null): StreamResult
    {
        if ($options->isSameServer()) {
            return new StreamResult(success: true, output: 'Same server — skipping target validation');
        }

        $result = $this->connectionValidator->validate($options->destination());

        if ($result->failed()) {
            return new StreamResult(
                success: false,
                error: sprintf('Target connection failed: %s', $result->error ?? 'Unknown error'),
            );
        }

        return new StreamResult(
            success: true,
            output: sprintf('Connected to target: %s (v%s)', $options->destination()->host, $result->serverVersion ?? '?'),
        );
    }

    protected function buildResult(array $steps): TransferResult
    {
        $last = end($steps);

        return new TransferResult(
            success: false,
            steps: $steps,
            error: $last instanceof StreamResult ? $last->error : 'Unknown error',
        );
    }
}
