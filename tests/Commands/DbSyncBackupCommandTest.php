<?php

use ArouiTarek\LaravelDbSync\DTOs\TransferResult;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use ArouiTarek\LaravelDbSync\Tests\TestCase;

uses(TestCase::class);

it('shows success when backup succeeds', function () {
    $orchestrator = Mockery::mock(TransferOrchestrator::class);
    $orchestrator->shouldReceive('backup')
        ->once()
        ->andReturn(new TransferResult(success: true, duration: 2.0, bytesTransferred: 10000));

    $this->instance(TransferOrchestrator::class, $orchestrator);

    $this->artisan('db-sync:backup')
        ->assertSuccessful();
});

it('shows failure when backup fails', function () {
    $orchestrator = Mockery::mock(TransferOrchestrator::class);
    $orchestrator->shouldReceive('backup')
        ->once()
        ->andReturn(new TransferResult(success: false, duration: 0.5, bytesTransferred: 0, error: 'Dump failed'));

    $this->instance(TransferOrchestrator::class, $orchestrator);

    $this->artisan('db-sync:backup')
        ->assertFailed();
});
