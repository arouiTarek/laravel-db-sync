<?php

use ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface;
use ArouiTarek\LaravelDbSync\Contracts\CompressionEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ConnectionValidatorInterface;
use ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface;
use ArouiTarek\LaravelDbSync\Contracts\ImportEngineInterface;
use ArouiTarek\LaravelDbSync\DTOs\BinaryCheckResult;
use ArouiTarek\LaravelDbSync\DTOs\Checkpoint;
use ArouiTarek\LaravelDbSync\DTOs\ConnectionResult;
use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\StreamResult;
use ArouiTarek\LaravelDbSync\DTOs\TransferManifest;
use ArouiTarek\LaravelDbSync\DTOs\TransferOptions;
use ArouiTarek\LaravelDbSync\Services\Stream\CheckpointManager;
use ArouiTarek\LaravelDbSync\Services\Stream\ParallelDumpService;
use ArouiTarek\LaravelDbSync\Services\Stream\ProcessStream;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;

beforeEach(function () {
    $this->tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'orch_test_' . uniqid();
    mkdir($this->tmpDir, 0755, true);

    $this->binaryChecker = Mockery::mock(BinaryCheckerInterface::class);
    $this->connectionValidator = Mockery::mock(ConnectionValidatorInterface::class);
    $this->exportEngine = Mockery::mock(ExportEngineInterface::class);
    $this->compressionEngine = Mockery::mock(CompressionEngineInterface::class);
    $this->importEngine = Mockery::mock(ImportEngineInterface::class);
    $this->processStream = Mockery::mock(ProcessStream::class);
    $this->checkpointManager = Mockery::mock(CheckpointManager::class);
    $this->parallelDumpService = Mockery::mock(ParallelDumpService::class);

    $this->orchestrator = new TransferOrchestrator(
        binaryChecker: $this->binaryChecker,
        connectionValidator: $this->connectionValidator,
        exportEngine: $this->exportEngine,
        compressionEngine: $this->compressionEngine,
        importEngine: $this->importEngine,
        parallelDumpService: $this->parallelDumpService,
        checkpointManager: $this->checkpointManager,
        processStream: $this->processStream,
    );

    $this->source = new DatabaseConfig(host: '127.0.0.1', database: 'test_db');
});

afterEach(function () {
    array_map('unlink', glob($this->tmpDir . DIRECTORY_SEPARATOR . '*'));
    rmdir($this->tmpDir);
});

it('returns failure when binary check fails', function () {
    $this->binaryChecker->shouldReceive('checkAll')
        ->once()
        ->andReturn([
            'mysqldump' => new BinaryCheckResult(binary: 'mysqldump', found: true, path: '/usr/bin/mysqldump'),
            'mysql' => new BinaryCheckResult(binary: 'mysql', found: false, error: 'Not found'),
        ]);

    $options = new TransferOptions(source: $this->source);
    $result = $this->orchestrator->transfer($options);

    expect($result->success)->toBeFalse()
        ->and($result->error)->toContain('mysql');
});

it('returns failure when source connection fails', function () {
    $this->binaryChecker->shouldReceive('checkAll')
        ->once()
        ->andReturn([
            'mysqldump' => new BinaryCheckResult(binary: 'mysqldump', found: true, path: '/usr/bin/mysqldump'),
            'mysql' => new BinaryCheckResult(binary: 'mysql', found: true, path: '/usr/bin/mysql'),
        ]);

    $this->connectionValidator->shouldReceive('validate')
        ->once()
        ->andReturn(new ConnectionResult(success: false, error: 'Connection refused'));

    $options = new TransferOptions(source: $this->source);
    $result = $this->orchestrator->transfer($options);

    expect($result->success)->toBeFalse()
        ->and($result->error)->toContain('Connection refused');
});

it('runs export on backup', function () {
    $this->binaryChecker->shouldReceive('checkAll')
        ->once()
        ->andReturn([
            'mysqldump' => new BinaryCheckResult(binary: 'mysqldump', found: true, path: '/usr/bin/mysqldump'),
            'mysql' => new BinaryCheckResult(binary: 'mysql', found: true, path: '/usr/bin/mysql'),
        ]);

    $this->connectionValidator->shouldReceive('validate')
        ->once()
        ->andReturn(new ConnectionResult(success: true, serverVersion: '8.0.32'));

    $this->parallelDumpService->shouldReceive('dump')
        ->once()
        ->andReturn(new StreamResult(success: true, bytesTransferred: 5000, duration: 1.5));

    $options = new TransferOptions(source: $this->source, backupDirectory: $this->tmpDir);
    $result = $this->orchestrator->backup($options);

    expect($result->success)->toBeTrue()
        ->and($result->bytesTransferred)->toBe(5000);
});

it('returns failure when export fails on backup', function () {
    $this->binaryChecker->shouldReceive('checkAll')
        ->once()
        ->andReturn([
            'mysqldump' => new BinaryCheckResult(binary: 'mysqldump', found: true, path: '/usr/bin/mysqldump'),
            'mysql' => new BinaryCheckResult(binary: 'mysql', found: true, path: '/usr/bin/mysql'),
        ]);

    $this->connectionValidator->shouldReceive('validate')
        ->once()
        ->andReturn(new ConnectionResult(success: true, serverVersion: '8.0.32'));

    $this->parallelDumpService->shouldReceive('dump')
        ->once()
        ->andReturn(new StreamResult(success: false, error: 'Export failed', bytesTransferred: 0));

    $options = new TransferOptions(source: $this->source, backupDirectory: $this->tmpDir);
    $result = $this->orchestrator->backup($options);

    expect($result->success)->toBeFalse()
        ->and($result->error)->toContain('Export failed');
});

it('runs full transfer pipeline successfully', function () {
    $this->binaryChecker->shouldReceive('checkAll')
        ->once()
        ->andReturn([
            'mysqldump' => new BinaryCheckResult(binary: 'mysqldump', found: true, path: '/usr/bin/mysqldump'),
            'mysql' => new BinaryCheckResult(binary: 'mysql', found: true, path: '/usr/bin/mysql'),
        ]);

    $this->connectionValidator->shouldReceive('validate')
        ->twice()
        ->andReturn(
            new ConnectionResult(success: true, serverVersion: '8.0.32'),
            new ConnectionResult(success: true, serverVersion: '8.0.32'),
        );

    $manifest = TransferManifest::create('test_db', ['users'], $this->tmpDir);
    $completedManifest = $manifest->withCheckpoint(
        \ArouiTarek\LaravelDbSync\DTOs\Checkpoint::start('users', $this->tmpDir . '/users.sql')->complete(100, 'abc'),
    );

    $this->checkpointManager->shouldReceive('listManifests')
        ->once()
        ->andReturn([$completedManifest]);

    $this->parallelDumpService->shouldReceive('dump')
        ->once()
        ->andReturn(new StreamResult(success: true, bytesTransferred: 10000, duration: 2.0));

    $importProcess = new \Symfony\Component\Process\Process([
        PHP_BINARY, '-r', 'echo "imported";',
    ]);
    $importProcess->run();

    $this->importEngine->shouldReceive('import')
        ->once()
        ->andReturn($importProcess);

    $options = new TransferOptions(
        source: $this->source,
        destination: new DatabaseConfig(host: 'dest.example.com', database: 'target'),
        backupDirectory: $this->tmpDir,
    );
    $result = $this->orchestrator->transfer($options);

    expect($result->success)->toBeTrue();
});

it('reports null progress for non-existent manifest', function () {
    $this->checkpointManager->shouldReceive('loadManifest')
        ->with('bad_id')
        ->andReturn(null);

    $progress = $this->orchestrator->getManifestProgress('bad_id');

    expect($progress)->toBeNull();
});

it('returns empty manifests list', function () {
    $this->checkpointManager->shouldReceive('listManifests')
        ->once()
        ->andReturn([]);

    $manifests = $this->orchestrator->getActiveManifests();

    expect($manifests)->toBeEmpty();
});

it('handles import from file with dry run', function () {
    $importFile = $this->tmpDir . '/import_test.sql';
    file_put_contents($importFile, 'CREATE TABLE test (id INT);');

    $this->binaryChecker->shouldReceive('checkAll')
        ->once()
        ->andReturn([
            'mysqldump' => new BinaryCheckResult(binary: 'mysqldump', found: true, path: '/usr/bin/mysqldump'),
            'mysql' => new BinaryCheckResult(binary: 'mysql', found: true, path: '/usr/bin/mysql'),
        ]);

    $options = new TransferOptions(
        source: $this->source,
        dryRun: true,
        importPath: $importFile,
    );

    $result = $this->orchestrator->importFromFile($options);

    expect($result->success)->toBeTrue()
        ->and($result->output)->toContain('DRY-RUN');
});
