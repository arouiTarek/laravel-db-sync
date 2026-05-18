<?php

use ArouiTarek\LaravelDbSync\DTOs\DatabaseConfig;
use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;
use ArouiTarek\LaravelDbSync\DTOs\StreamResult;
use ArouiTarek\LaravelDbSync\Services\Export\MySqlDumpService;
use ArouiTarek\LaravelDbSync\Services\Stream\CheckpointManager;
use ArouiTarek\LaravelDbSync\Services\Stream\ParallelDumpService;
use ArouiTarek\LaravelDbSync\Services\Stream\ProcessStream;

beforeEach(function () {
    $this->tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pds_test_' . uniqid();
    mkdir($this->tmpDir, 0755, true);

    $this->dumpService = Mockery::mock(MySqlDumpService::class);
    $this->processStream = Mockery::mock(ProcessStream::class);
    $this->checkpointManager = new CheckpointManager($this->tmpDir);

    $this->service = new ParallelDumpService(
        $this->dumpService,
        $this->processStream,
        $this->checkpointManager,
    );
});

afterEach(function () {
    array_map('unlink', glob($this->tmpDir . DIRECTORY_SEPARATOR . '*.json'));
    rmdir($this->tmpDir);
});

it('dumps tables and returns result', function () {
    $config = new DatabaseConfig(database: 'test');
    $options = new ExportOptions;

    $this->dumpService->shouldReceive('getCommand')
        ->times(2)
        ->andReturn(
            PHP_OS_FAMILY === 'Windows' ? 'echo table1_dump' : 'echo "table1_dump"',
            PHP_OS_FAMILY === 'Windows' ? 'echo table2_dump' : 'echo "table2_dump"',
        );

    $this->processStream->shouldReceive('streamToFile')
        ->times(2)
        ->andReturn(new StreamResult(success: true, bytesTransferred: 100));

    $result = $this->service->dump($config, $options, ['table1', 'table2'], $this->tmpDir, 2);

    expect($result)->toBeInstanceOf(StreamResult::class)
        ->and($result->successful())->toBeTrue()
        ->and($result->bytesTransferred)->toBe(200);
});

it('handles dump failures gracefully', function () {
    $config = new DatabaseConfig(database: 'test');
    $options = new ExportOptions;

    $this->dumpService->shouldReceive('getCommand')
        ->once()
        ->andReturn('exit 1');

    $this->processStream->shouldReceive('streamToFile')
        ->once()
        ->andReturn(new StreamResult(success: false, error: 'Command failed', bytesTransferred: 0));

    $result = $this->service->dump($config, $options, ['failing_table'], $this->tmpDir, 1);

    expect($result->successful())->toBeFalse();
});

it('resumes from a previous manifest', function () {
    $config = new DatabaseConfig(database: 'resume_test');
    $options = new ExportOptions;

    $manifest = $this->checkpointManager->createManifest('resume_test', ['t1', 't2', 't3'], $this->tmpDir);

    $this->checkpointManager->markTableCompleted($manifest, 't1', $this->tmpDir . '/t1.sql', 100);

    $this->dumpService->shouldReceive('getCommand')
        ->times(2)
        ->andReturn(
            PHP_OS_FAMILY === 'Windows' ? 'echo t2_data' : 'echo "t2_data"',
            PHP_OS_FAMILY === 'Windows' ? 'echo t3_data' : 'echo "t3_data"',
        );

    $this->processStream->shouldReceive('streamToFile')
        ->times(2)
        ->andReturn(new StreamResult(success: true, bytesTransferred: 200));

    $result = $this->service->resume($config, $options, $manifest->id, $this->tmpDir);

    expect($result->successful())->toBeTrue()
        ->and($result->bytesTransferred)->toBe(400);
});

it('returns error for non-existent manifest on resume', function () {
    $config = new DatabaseConfig(database: 'test');
    $options = new ExportOptions;

    $result = $this->service->resume($config, $options, 'does_not_exist', $this->tmpDir);

    expect($result->successful())->toBeFalse()
        ->and($result->error)->toContain('Manifest not found');
});
