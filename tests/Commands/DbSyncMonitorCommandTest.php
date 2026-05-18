<?php

use ArouiTarek\LaravelDbSync\Services\TransferOrchestrator;
use ArouiTarek\LaravelDbSync\Tests\TestCase;

uses(TestCase::class);

it('shows all manifests when no id given', function () {
    $orchestrator = Mockery::mock(TransferOrchestrator::class);
    $orchestrator->shouldReceive('getActiveManifests')
        ->once()
        ->andReturn([]);

    $this->instance(TransferOrchestrator::class, $orchestrator);

    $this->artisan('db-sync:monitor')
        ->assertSuccessful();
});

it('shows not found for non-existent manifest', function () {
    $orchestrator = Mockery::mock(TransferOrchestrator::class);
    $orchestrator->shouldReceive('getManifestProgress')
        ->with('bad_id')
        ->once()
        ->andReturn(null);

    $this->instance(TransferOrchestrator::class, $orchestrator);

    $this->artisan('db-sync:monitor', ['manifest' => 'bad_id'])
        ->assertFailed();
});
