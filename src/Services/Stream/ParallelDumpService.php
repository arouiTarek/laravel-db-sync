<?php

namespace ArouiTarek\LaravelDbSync\Services\Stream;

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;
use ArouiTarek\LaravelDbSync\DTOs\StreamResult;
use ArouiTarek\LaravelDbSync\DTOs\TransferManifest;
use ArouiTarek\LaravelDbSync\Services\Export\MySqlDumpService;

class ParallelDumpService
{
    public function __construct(
        protected readonly MySqlDumpService $dumpService,
        protected readonly ProcessStream $stream,
        protected readonly CheckpointManager $checkpointManager,
    ) {}

    public function dump(
        DatabaseConfig $config,
        ExportOptions $baseOptions,
        array $tables,
        string $outputDir,
        int $concurrency = 4,
        ?callable $onTableProgress = null,
    ): StreamResult {
        $manifest = $this->checkpointManager->createManifest(
            database: $config->database,
            tables: $tables,
            outputDir: $outputDir,
            concurrency: $concurrency,
        );

        return $this->dumpWithManifest($config, $baseOptions, $manifest, $outputDir, $onTableProgress);
    }

    public function resume(
        DatabaseConfig $config,
        ExportOptions $baseOptions,
        string $manifestId,
        string $outputDir,
        ?callable $onTableProgress = null,
    ): StreamResult {
        $manifest = $this->checkpointManager->loadManifest($manifestId);

        if ($manifest === null) {
            return new StreamResult(
                success: false,
                error: sprintf('Manifest not found: %s', $manifestId),
            );
        }

        return $this->dumpWithManifest($config, $baseOptions, $manifest, $outputDir, $onTableProgress);
    }

    protected function dumpWithManifest(
        DatabaseConfig $config,
        ExportOptions $baseOptions,
        TransferManifest $manifest,
        string $outputDir,
        ?callable $onTableProgress = null,
    ): StreamResult {
        $remaining = $this->checkpointManager->getRemainingTables($manifest);
        $allResults = [];
        $totalBytes = 0;
        $startTime = microtime(true);

        $batches = array_chunk($remaining, $manifest->concurrency);

        foreach ($batches as $batch) {
            $processes = [];

            foreach ($batch as $table) {
                $tableOutput = $outputDir . DIRECTORY_SEPARATOR . $table . '.sql';

                $tableOptions = $this->buildTableOptions($baseOptions, $table, $tableOutput);

                $command = $this->dumpService->getCommand($config, $tableOptions);

                $process = \Symfony\Component\Process\Process::fromShellCommandline($command);

                if ($baseOptions->timeout > 0) {
                    $process->setTimeout($baseOptions->timeout);
                }

                $process->start();
                $processes[$table] = $process;
            }

            foreach ($processes as $table => $process) {
                $tableOutput = $outputDir . DIRECTORY_SEPARATOR . $table . '.sql';

                $result = $this->stream->streamToFile($process, $tableOutput, $onTableProgress);

                $allResults[$table] = $result;
                $totalBytes += $result->bytesTransferred;

                $this->checkpointManager->markTableCompleted(
                    $manifest,
                    $table,
                    $tableOutput,
                    file_exists($tableOutput) ? filesize($tableOutput) : 0,
                    file_exists($tableOutput) ? md5_file($tableOutput) : null,
                );

                if (!$result->successful()) {
                    $manifest = $this->checkpointManager->loadManifest($manifest->id);
                }
            }
        }

        $duration = microtime(true) - $startTime;

        $anyFailed = array_filter($allResults, fn (StreamResult $r) => $r->failed());

        return new StreamResult(
            success: empty($anyFailed),
            bytesTransferred: $totalBytes,
            duration: $duration,
            throughput: $duration > 0 ? $totalBytes / $duration : 0,
            tableResults: array_map(fn (StreamResult $r) => $r->toArray(), $allResults),
            error: !empty($anyFailed) ? 'Some tables failed to dump' : null,
        );
    }

    protected function buildTableOptions(ExportOptions $base, string $table, string $outputFile): ExportOptions
    {
        return new ExportOptions(
            tables: [$table],
            excludeTables: null,
            where: $base->where,
            singleTransaction: $base->singleTransaction,
            quick: $base->quick,
            noTablespaces: $base->noTablespaces,
            addDropTable: $base->addDropTable,
            lockTables: $base->lockTables,
            compact: $base->compact,
            completeInsert: $base->completeInsert,
            extendedInsert: $base->extendedInsert,
            hexBlob: $base->hexBlob,
            noData: $base->noData,
            includeTriggers: $base->includeTriggers,
            includeRoutines: $base->includeRoutines,
            includeEvents: $base->includeEvents,
            outputPath: $outputFile,
            timeout: $base->timeout,
        );
    }
}
