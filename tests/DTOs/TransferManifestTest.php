<?php

use ArouiTarek\LaravelDbSync\DTOs\Checkpoint;
use ArouiTarek\LaravelDbSync\DTOs\TransferManifest;

it('creates a manifest from tables list', function () {
    $manifest = TransferManifest::create('my_app', ['users', 'posts'], '/backups', 4);

    expect($manifest->database)->toBe('my_app')
        ->and($manifest->status)->toBe('in_progress')
        ->and($manifest->concurrency)->toBe(4)
        ->and($manifest->checkpoints)->toHaveCount(2);
});

it('identifies remaining tables', function () {
    $checkpoint = Checkpoint::start('users', '/backups/users.sql')->complete(100, 'chk');

    $checkpoints = [
        $checkpoint,
        Checkpoint::start('posts', '/backups/posts.sql'),
    ];

    $manifest = new TransferManifest(
        id: 'test_123',
        database: 'app',
        createdAt: '2026-01-01 00:00:00',
        checkpoints: $checkpoints,
    );

    expect($manifest->getRemainingTables())->toBe(['posts'])
        ->and($manifest->isComplete())->toBeFalse();
});

it('detects complete manifest', function () {
    $checkpoints = [
        Checkpoint::start('users', '/backups/users.sql')->complete(100, 'a'),
        Checkpoint::start('posts', '/backups/posts.sql')->complete(200, 'b'),
    ];

    $manifest = new TransferManifest(
        id: 'test_456',
        database: 'app',
        createdAt: '2026-01-01 00:00:00',
        checkpoints: $checkpoints,
        status: 'in_progress',
    );

    expect($manifest->isComplete())->toBeTrue();
});

it('updates checkpoint via withCheckpoint', function () {
    $manifest = TransferManifest::create('test', ['t1', 't2'], '/out');

    $updated = $manifest->withCheckpoint(
        Checkpoint::start('t1', '/out/t1.sql')->complete(500, 'crc'),
    );

    expect($updated->getCheckpoint('t1')->completed)->toBeTrue()
        ->and($manifest->getCheckpoint('t1')->completed)->toBeFalse();
});

it('converts to and from array', function () {
    $original = TransferManifest::create('my_db', ['a', 'b'], '/tmp', 2);

    $array = $original->toArray();
    $restored = TransferManifest::fromArray($array);

    expect($restored->database)->toBe('my_db')
        ->and($restored->concurrency)->toBe(2)
        ->and($restored->checkpoints)->toHaveCount(2);
});
