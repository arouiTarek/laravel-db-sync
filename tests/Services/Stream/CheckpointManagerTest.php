<?php

use ArouiTarek\LaravelDbSync\Services\Stream\CheckpointManager;

beforeEach(function () {
    $this->tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'db_sync_test_' . uniqid();
    mkdir($this->tmpDir, 0755, true);
    $this->manager = new CheckpointManager($this->tmpDir);
});

afterEach(function () {
    array_map('unlink', glob($this->tmpDir . DIRECTORY_SEPARATOR . '*.json'));
    rmdir($this->tmpDir);
});

it('creates and saves a manifest', function () {
    $manifest = $this->manager->createManifest('test_db', ['users', 'posts'], '/backups');

    expect($manifest->database)->toBe('test_db')
        ->and($manifest->checkpoints)->toHaveCount(2)
        ->and($manifest->status)->toBe('in_progress');

    $path = $this->tmpDir . DIRECTORY_SEPARATOR . $manifest->id . '.json';
    expect(file_exists($path))->toBeTrue();
});

it('loads a manifest by id', function () {
    $original = $this->manager->createManifest('app', ['t1', 't2'], '/out');

    $loaded = $this->manager->loadManifest($original->id);

    expect($loaded)->not->toBeNull()
        ->and($loaded->database)->toBe('app')
        ->and($loaded->checkpoints)->toHaveCount(2);
});

it('returns null for non-existent manifest', function () {
    $loaded = $this->manager->loadManifest('non_existent_id');

    expect($loaded)->toBeNull();
});

it('tracks remaining tables', function () {
    $manifest = $this->manager->createManifest('db', ['a', 'b', 'c'], '/out');

    $remaining = $this->manager->getRemainingTables($manifest);

    expect($remaining)->toBe(['a', 'b', 'c']);
});

it('marks a table as completed', function () {
    $manifest = $this->manager->createManifest('db', ['x', 'y'], '/out');

    $updated = $this->manager->markTableCompleted($manifest, 'x', '/out/x.sql', 500, 'crc123');

    expect($updated->getCheckpoint('x')->completed)->toBeTrue()
        ->and($updated->getCheckpoint('x')->fileSize)->toBe(500);

    $remaining = $this->manager->getRemainingTables($updated);
    expect($remaining)->toBe(['y']);
});

it('lists all manifests', function () {
    $this->manager->createManifest('db1', ['a'], '/out');
    $this->manager->createManifest('db2', ['b'], '/out');

    $manifests = $this->manager->listManifests();

    expect($manifests)->toHaveCount(2);
});
