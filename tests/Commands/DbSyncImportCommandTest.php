<?php

use ArouiTarek\LaravelDbSync\DTOs\TransferResult;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use ArouiTarek\LaravelDbSync\Tests\TestCase;

uses(TestCase::class);

it('fails when import file does not exist', function () {
    $this->artisan('db-sync:import', ['path' => '/nonexistent/file.sql'])
        ->assertFailed();
});

it('fails when import file is not readable', function () {
    $path = tempnam(sys_get_temp_dir(), 'import_test_');
    chmod($path, 0000);

    $this->artisan('db-sync:import', ['path' => $path])
        ->assertFailed();

    chmod($path, 0644);
    unlink($path);
});

it('shows success when import succeeds', function () {
    $path = tempnam(sys_get_temp_dir(), 'import_test_');
    file_put_contents($path, 'CREATE TABLE test (id INT);');

    $orchestrator = Mockery::mock(TransferOrchestrator::class);
    $orchestrator->shouldReceive('importFromFile')
        ->once()
        ->andReturn(new TransferResult(success: true, duration: 1.0));

    $this->instance(TransferOrchestrator::class, $orchestrator);

    $this->artisan('db-sync:import', ['path' => $path])
        ->assertSuccessful();

    unlink($path);
});
