<?php

use ArouiTarek\LaravelDbSync\DTOs\TransferResult;
use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use ArouiTarek\LaravelDbSync\Tests\TestCase;

uses(TestCase::class);

it('shows success when transfer succeeds', function () {
    $orchestrator = Mockery::mock(TransferOrchestrator::class);
    $orchestrator->shouldReceive('transfer')
        ->once()
        ->andReturn(new TransferResult(success: true, duration: 1.5, bytesTransferred: 5000));

    $this->instance(TransferOrchestrator::class, $orchestrator);

    $this->artisan('db-sync:transfer')
        ->assertSuccessful();
});

it('shows failure when transfer fails', function () {
    $orchestrator = Mockery::mock(TransferOrchestrator::class);
    $orchestrator->shouldReceive('transfer')
        ->once()
        ->andReturn(new TransferResult(success: false, duration: 0.5, bytesTransferred: 0, error: 'Connection failed'));

    $this->instance(TransferOrchestrator::class, $orchestrator);

    $this->artisan('db-sync:transfer')
        ->assertFailed();
});
